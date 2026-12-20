<?php

declare(strict_types=1);

namespace AiNostra\Persons;

use AiNostra\Lifecycle\Contracts\LifecycleEvent;
use AiNostra\Lifecycle\Contracts\Projector;
use AiNostra\Lifecycle\Models\EventRecord;
use AiNostra\Persons\Duplicates\DuplicateKey;
use AiNostra\Persons\LifeEvents\Born;
use AiNostra\Persons\LifeEvents\Died;
use AiNostra\Persons\LifeEvents\NameChanged;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps the persons row in step with the effective history.
 */
final class PersonProjector implements Projector
{
    public function reset(Model $subject): void
    {
        $subject->fill([
            'given_name' => null,
            'family_name' => null,
            'patronymic' => null,
            'name_locale' => null,
            'sex' => Sex::NotKnown,
            'birth_date' => null,
            'birth_country' => null,
            'birth_region' => null,
            'birth_city' => null,
            'is_deceased' => false,
            'died_on' => null,
            'duplicate_key' => null,
        ]);
    }

    public function apply(Model $subject, LifecycleEvent $event, EventRecord $record): void
    {
        match (true) {
            $event instanceof Born => $subject->fill([
                ...self::name($event->name),
                'sex' => $event->sex,
                'birth_date' => $event->occurredOn,
                'birth_country' => $event->place?->country,
                'birth_region' => $event->place?->region,
                'birth_city' => $event->place?->city,
                'duplicate_key' => DuplicateKey::for($event->name, $event->occurredOn, $event->place?->country, $event->sex),
            ]),
            $event instanceof NameChanged => $subject->fill(self::name($event->name)),
            $event instanceof Died => $subject->fill(['is_deceased' => true, 'died_on' => $event->occurredOn]),
            default => null,
        };
    }

    /**
     * @return array<string, string|null>
     */
    private static function name(PersonName $name): array
    {
        return [
            'given_name' => $name->given,
            'family_name' => $name->family,
            'patronymic' => $name->patronymic,
            'name_locale' => $name->locale,
        ];
    }
}
