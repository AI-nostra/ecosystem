<?php

declare(strict_types=1);

namespace AiNostra\Persons;

use AiNostra\Lifecycle\Contracts\LifecycleEvent;
use AiNostra\Lifecycle\Models\EventRecord;
use AiNostra\PartialDate\PartialDate;
use AiNostra\Persons\Duplicates\DuplicateDetector;
use AiNostra\Persons\Events\PersonCorrected;
use AiNostra\Persons\Events\PersonDied;
use AiNostra\Persons\Events\PersonNameChanged;
use AiNostra\Persons\Events\PersonRegistered;
use AiNostra\Persons\Events\PossibleDuplicateDetected;
use AiNostra\Persons\Exceptions\PossibleDuplicate;
use AiNostra\Persons\LifeEvents\Born;
use AiNostra\Persons\LifeEvents\Died;
use AiNostra\Persons\LifeEvents\NameChanged;
use AiNostra\Persons\Models\Person;
use DateTimeInterface;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Psr\Log\LoggerInterface;

/**
 * Records persons' life events. Behind the Persons facade. Each call builds the event, runs
 * the lifecycle and domain rules, stores the event and updates the persons row in one
 * transaction, then dispatches a Person* event after commit.
 *
 *     $person = Persons::register(new PersonName('Nino', 'Beridze'), Sex::Female, '1990-05', Place::country('GE'));
 *     Persons::changeName($person, new PersonName('Nino', 'Kapanadze'), NameChangeReason::Marriage, '2015-06-20');
 *     Persons::recordDeath($person, '2080');
 */
final readonly class PersonRegistry
{
    public function __construct(
        private Container $container,
        private DuplicateDetector $duplicates,
    ) {}

    /**
     * @param  list<Person|string>  $parents  parent records or their keys
     */
    public function register(
        PersonName $name,
        Sex $sex = Sex::NotKnown,
        PartialDate|DateTimeInterface|string|null $birthDate = null,
        ?Place $birthPlace = null,
        array $parents = [],
        bool $allowDuplicate = false,
        ?string $recordedBy = null,
    ): Person {
        $birthDate = self::date($birthDate);
        $matches = $this->duplicates->find($name, $sex, $birthDate, $birthPlace);
        $reject = $this->container->make(Repository::class)->get('persons.duplicates', 'warn') === 'reject';

        if ($matches->isNotEmpty() && $reject && ! $allowDuplicate) {
            throw new PossibleDuplicate($matches);
        }

        $person = new Person;
        $record = $person->lifecycle()->record(new Born(
            $name,
            $sex,
            $birthPlace,
            array_map(static fn (Person|string $parent): string => $parent instanceof Person ? $parent->id : $parent, $parents),
            $birthDate,
        ), $recordedBy);

        if ($matches->isNotEmpty()) {
            if ($allowDuplicate) {
                $this->container->make(LoggerInterface::class)->info('Possible duplicate person registered by override.', [
                    'person' => $person->id,
                    'matches' => $matches->pluck('id')->all(),
                    'recorded_by' => $recordedBy,
                ]);
            }

            $this->dispatch(new PossibleDuplicateDetected($person, $matches, $allowDuplicate));
        }

        $this->dispatch(new PersonRegistered($person, $record));

        return $person;
    }

    public function changeName(
        Person $person,
        PersonName $name,
        NameChangeReason $reason = NameChangeReason::Other,
        PartialDate|DateTimeInterface|string|null $on = null,
        ?string $recordedBy = null,
    ): EventRecord {
        $record = $person->lifecycle()->record(new NameChanged($name, $reason, self::date($on)), $recordedBy);
        $this->dispatch(new PersonNameChanged($person, $record));

        return $record;
    }

    public function recordDeath(
        Person $person,
        PartialDate|DateTimeInterface|string|null $on = null,
        ?Place $place = null,
        ?string $recordedBy = null,
    ): EventRecord {
        $record = $person->lifecycle()->record(new Died($place, self::date($on)), $recordedBy);
        $this->dispatch(new PersonDied($person, $record));

        return $record;
    }

    /**
     * Replaces a wrongly recorded event with a corrected one of the same type. The original
     * stays in the history; the corrected history must still pass every rule.
     */
    public function correct(Person $person, EventRecord|int $original, LifecycleEvent $corrected, ?string $recordedBy = null): EventRecord
    {
        $record = $person->lifecycle()->correct($original, $corrected, $recordedBy);
        $this->dispatch(new PersonCorrected($person, $record));

        return $record;
    }

    /**
     * Removes an event that should never have been recorded, e.g. a death recorded for the
     * wrong person. The rows stay for audit.
     */
    public function void(Person $person, EventRecord|int $original, ?string $reason = null, ?string $recordedBy = null): EventRecord
    {
        $record = $person->lifecycle()->void($original, $reason, $recordedBy);
        $this->dispatch(new PersonCorrected($person, $record));

        return $record;
    }

    private static function date(PartialDate|DateTimeInterface|string|null $date): ?PartialDate
    {
        return match (true) {
            $date === null, $date === '' => null,
            $date instanceof PartialDate => $date,
            $date instanceof DateTimeInterface => PartialDate::fromDate($date),
            default => PartialDate::parse($date),
        };
    }

    private function dispatch(object $event): void
    {
        $this->container->make(Dispatcher::class)->dispatch($event);
    }
}
