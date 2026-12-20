<?php

declare(strict_types=1);

use AiNostra\Lifecycle\Exceptions\LifecycleViolation;
use AiNostra\Lifecycle\Models\EventRecord;
use AiNostra\PartialDate\PartialDate;
use AiNostra\Persons\Events\PersonCorrected;
use AiNostra\Persons\Events\PersonDied;
use AiNostra\Persons\Events\PersonNameChanged;
use AiNostra\Persons\Events\PersonRegistered;
use AiNostra\Persons\Events\PossibleDuplicateDetected;
use AiNostra\Persons\Exceptions\PossibleDuplicate;
use AiNostra\Persons\Facades\Persons;
use AiNostra\Persons\LifeEvents\Born;
use AiNostra\Persons\LifeEvents\Died;
use AiNostra\Persons\LifeEvents\NameChanged;
use AiNostra\Persons\Models\Person;
use AiNostra\Persons\NameChangeReason;
use AiNostra\Persons\PersonName;
use AiNostra\Persons\Place;
use AiNostra\Persons\Sex;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;

function nino(string $birthDate = '1990-05-12', string $family = 'Beridze'): Person
{
    return Persons::register(new PersonName('Nino', $family, locale: 'ka-Latn'), Sex::Female, $birthDate, new Place('ge', city: 'Tbilisi'));
}

describe('value objects', function (): void {
    it('cleans and formats names', function (): void {
        $name = new PersonName('  Nino ', 'Beridze', 'Giorgis   asuli');

        expect($name->given)->toBe('Nino')
            ->and($name->patronymic)->toBe('Giorgis asuli')
            ->and($name->full())->toBe('Nino Giorgis asuli Beridze')
            ->and(PersonName::fromArray($name->jsonSerialize())->equals($name))->toBeTrue()
            ->and(fn () => new PersonName(' ', null))->toThrow(InvalidArgumentException::class);
    });

    it('accepts current and historical country codes', function (): void {
        expect((new Place('ge', 'Imereti', 'Kutaisi'))->country)->toBe('GE')
            ->and((string) new Place('GE', 'Imereti', 'Kutaisi'))->toBe('Kutaisi, Imereti, GE')
            ->and(Place::country('SUHH')->isHistorical())->toBeTrue()
            ->and(fn () => new Place('Georgia'))->toThrow(InvalidArgumentException::class);
    });

    it('codes sex per ISO/IEC 5218', function (): void {
        expect(Sex::NotApplicable->value)->toBe(9)
            ->and(Sex::from(2))->toBe(Sex::Female);
    });
});

describe('registering', function (): void {
    it('registers a person through a Birth event and projects the row', function (): void {
        Event::fake([PersonRegistered::class]);

        $person = nino();

        expect($person->exists)->toBeTrue()
            ->and($person->name()?->full())->toBe('Nino Beridze')
            ->and($person->name_locale)->toBe('ka-Latn')
            ->and($person->sex)->toBe(Sex::Female)
            ->and((string) $person->birth_date)->toBe('1990-05-12')
            ->and($person->birthPlace()?->city)->toBe('Tbilisi')
            ->and($person->isAlive())->toBeTrue()
            ->and($person->duplicate_key)->toHaveLength(64)
            ->and($person->history()->start()?->event)->toBeInstanceOf(Born::class);

        $fresh = Person::query()->findOrFail($person->id);
        expect($fresh->name()?->full())->toBe('Nino Beridze')
            ->and((string) $fresh->birth_date)->toBe('1990-05-12');

        Event::assertDispatched(PersonRegistered::class, fn (PersonRegistered $e): bool => $e->person->is($person));
    });

    it('registers with a partial or unknown birth date and parents', function (): void {
        $mother = nino('1965');
        $child = Persons::register(new PersonName('Luka', 'Beridze'), Sex::Male, '1990-05', parents: [$mother]);
        $foundling = Persons::register(new PersonName(null, 'Unknown'));

        expect((string) $child->birth_date)->toBe('1990-05')
            ->and($child->history()->latest(Born::class)?->parents)->toBe([$mother->id])
            ->and($foundling->birth_date)->toBeNull()
            ->and($foundling->sex)->toBe(Sex::NotKnown)
            ->and($foundling->ageOn())->toBeNull();
    });

    it('stores value objects in the event payload and reads them back', function (): void {
        $person = nino();
        $born = Persons::register(new PersonName('Ana'), Sex::Female)->history()->latest(Born::class);
        $record = $person->lifecycleRecords()->firstOrFail();

        expect($record->payload['name'])->toBe(['given' => 'Nino', 'family' => 'Beridze', 'patronymic' => null, 'locale' => 'ka-Latn'])
            ->and($record->payload['place'])->toBe(['country' => 'GE', 'region' => null, 'city' => 'Tbilisi'])
            ->and($record->payload['sex'])->toBe(2)
            ->and($born?->name->given)->toBe('Ana');
    });
});

describe('name changes', function (): void {
    it('changes the name and answers what it was on a date', function (): void {
        Event::fake([PersonNameChanged::class]);
        $person = nino();

        Persons::changeName($person, new PersonName('Nino', 'Kapanadze'), NameChangeReason::Marriage, '2015-06-20');
        Persons::changeName($person, new PersonName('Nino', 'Beridze'), NameChangeReason::Divorce, '2020');

        expect($person->name()?->family)->toBe('Beridze')
            ->and($person->nameOn('2015-06-19')?->family)->toBe('Beridze')
            ->and($person->nameOn('2015-06-20')?->family)->toBe('Kapanadze')
            ->and($person->nameOn('2020-05-01')?->family)->toBe('Kapanadze') // the 2020 change may not have happened yet
            ->and($person->nameOn('2021-01-01')?->family)->toBe('Beridze')
            ->and($person->nameOn('1980')?->family)->toBeNull()
            ->and($person->history()->latest(NameChanged::class)?->reason)->toBe(NameChangeReason::Divorce);

        Event::assertDispatchedTimes(PersonNameChanged::class, 2);
    });

    it('rejects a change to the same name or before birth', function (): void {
        $person = nino();

        expect(fn () => Persons::changeName($person, new PersonName('Nino', 'Beridze', locale: 'ka-Latn')))
            ->toThrow(fn (LifecycleViolation $e) => expect($e->rule)->toBe('same_name'))
            ->and(fn () => Persons::changeName($person, new PersonName('Nino', 'K'), on: '1989'))
            ->toThrow(fn (LifecycleViolation $e) => expect($e->rule)->toBe('before_start'));
    });
});

describe('death', function (): void {
    it('records death and refuses events afterwards', function (): void {
        Event::fake([PersonDied::class]);
        $person = nino();

        Persons::recordDeath($person, '2080-02', new Place('FR', city: 'Paris'));

        expect($person->isAlive())->toBeFalse()
            ->and((string) $person->died_on)->toBe('2080-02')
            ->and($person->history()->latest(Died::class)?->place?->country)->toBe('FR')
            ->and(fn () => Persons::recordDeath($person))->toThrow(fn (LifecycleViolation $e) => expect($e->rule)->toBe('already_ended'))
            ->and(fn () => Persons::changeName($person, new PersonName('Nino', 'X'), on: '2081'))->toThrow(LifecycleViolation::class);

        Event::assertDispatched(PersonDied::class);
    });

    it('accepts an undated death and a death dated in the birth year', function (): void {
        $undated = nino('1990');
        Persons::recordDeath($undated);

        $sameYear = nino('1990-05-12', 'Abashidze');
        Persons::recordDeath($sameYear, '1990'); // possibly after birth, so accepted

        expect($undated->is_deceased)->toBeTrue()
            ->and($undated->died_on)->toBeNull()
            ->and($sameYear->is_deceased)->toBeTrue();
    });
});

describe('corrections', function (): void {
    it('corrects the birth record and keeps the original', function (): void {
        Event::fake([PersonCorrected::class]);
        $person = nino('1990-05-12');
        $born = $person->lifecycleRecords()->firstOrFail();

        Persons::correct($person, $born, new Born(new PersonName('Nino', 'Beridze'), Sex::Female, Place::country('GE'), [], PartialDate::parse('1991-05-12')));

        expect((string) $person->birth_date)->toBe('1991-05-12')
            ->and($person->lifecycle()->records())->toHaveCount(2)
            ->and($person->history()->count())->toBe(1);

        Event::assertDispatched(PersonCorrected::class);
    });

    it('rejects a correction that breaks the history', function (): void {
        $person = nino('1990-05-12');
        Persons::recordDeath($person, '2050');
        $born = $person->lifecycleRecords()->where('type', Born::type())->firstOrFail();

        Persons::correct($person, $born, new Born(new PersonName('Nino'), Sex::Female, occurredOn: PartialDate::parse('2060')));
    })->throws(LifecycleViolation::class);

    it('voids a death recorded for the wrong person', function (): void {
        $person = nino();
        $death = Persons::recordDeath($person, '2024');

        Persons::void($person, $death, 'wrong person');

        expect($person->isAlive())->toBeTrue()
            ->and($person->died_on)->toBeNull()
            ->and(EventRecord::in('person_events')->where('person_id', $person->id)->count())->toBe(3);
    });

    it('rebuilds the row from the history', function (): void {
        $person = nino();
        Persons::changeName($person, new PersonName('Nino', 'Kapanadze'), NameChangeReason::Marriage, '2015');
        Person::query()->whereKey($person->id)->update(['family_name' => 'tampered', 'duplicate_key' => null]);

        expect(Artisan::call('lifecycle:rebuild', ['model' => Person::class]))->toBe(0)
            ->and($person->fresh()?->family_name)->toBe('Kapanadze')
            ->and($person->fresh()?->duplicate_key)->toBe($person->duplicate_key);
    });
});

describe('duplicates', function (): void {
    it('warns about a possible duplicate by default', function (): void {
        Event::fake([PossibleDuplicateDetected::class]);
        $first = nino();

        $second = Persons::register(new PersonName('NINO', ' beridze '), Sex::Female, '1990-05-12', Place::country('GE'));

        expect($second->id)->not->toBe($first->id);
        Event::assertDispatched(PossibleDuplicateDetected::class, fn (PossibleDuplicateDetected $e): bool => $e->matches->first()?->is($first) === true && ! $e->overridden);
    });

    it('rejects duplicates when configured, unless overridden', function (): void {
        config()->set('persons.duplicates', 'reject');
        Event::fake([PossibleDuplicateDetected::class]);
        nino();

        expect(fn () => nino())->toThrow(PossibleDuplicate::class, 'may already be registered');

        $override = Persons::register(new PersonName('Nino', 'Beridze'), Sex::Female, '1990-05-12', Place::country('GE'), allowDuplicate: true, recordedBy: 'operator-7');

        expect($override->exists)->toBeTrue();
        Event::assertDispatched(PossibleDuplicateDetected::class, fn (PossibleDuplicateDetected $e): bool => $e->overridden);
    });

    it('does not flag people who differ', function (): void {
        Event::fake([PossibleDuplicateDetected::class]);
        nino();
        nino('1990-05-13');
        Persons::register(new PersonName('Nino', 'Beridze'), Sex::Male, '1990-05-12', Place::country('GE'));

        Event::assertNotDispatched(PossibleDuplicateDetected::class);
    });
});

describe('queries', function (): void {
    it('filters by life status, birth country and birth date', function (): void {
        $a = nino('1990-05-12');
        $b = nino('1990', 'Abashidze');
        $c = Persons::register(new PersonName('Jean', 'Dupont'), Sex::Male, '1985-01-01', Place::country('FR'));
        Persons::recordDeath($c, '2020');

        expect(Person::query()->alive()->bornIn('ge')->pluck('id')->sort()->values()->all())->toBe(collect([$a->id, $b->id])->sort()->values()->all())
            ->and(Person::query()->deceased()->pluck('id')->all())->toBe([$c->id])
            ->and(Person::query()->bornBetween('1990-01-01', '1990-06-30')->pluck('id')->all())->toBe([$a->id])
            ->and(Person::query()->bornBetween('1990', '1990')->count())->toBe(2);
    });

    it('computes age ranges from partial birth dates', function (): void {
        $exact = nino('1990-05-12');
        $year = nino('1990', 'Abashidze');

        expect($exact->ageOn(PartialDate::parse('2020-05-12'))?->min)->toBe(30)
            ->and($exact->ageOn(PartialDate::parse('2020-05-12'))?->max)->toBe(30)
            ->and($year->ageOn(PartialDate::parse('2020-06-01'))?->min)->toBe(29)
            ->and($year->ageOn(PartialDate::parse('2020-06-01'))?->max)->toBe(30);
    });
});
