# ai-nostra/persons

Register persons through their life events. Version 1 covers birth (the registration), name
changes, death and corrections, with partial dates throughout. The `persons` row is a
projection that can always be rebuilt from the `person_events` history.

> **Read-only repository.** This is a split of the [AI-nostra/ecosystem](https://github.com/AI-nostra/ecosystem)
> monorepo. Please open issues and pull requests there.

## Installation

```bash
composer require ai-nostra/persons
php artisan vendor:publish --tag=persons-migrations
php artisan migrate
```

Requires PHP 8.4+ and Laravel 13. Built on [lifecycle](https://github.com/AI-nostra/lifecycle) and
[partial-date](https://github.com/AI-nostra/partial-date). Documents connect through the
person-documents bridge; persons itself does not depend on documents.

## Recording life events

```php
use AiNostra\Persons\Facades\Persons;
use AiNostra\Persons\{PersonName, Place, Sex, NameChangeReason};

$nino = Persons::register(
    new PersonName('Nino', 'Beridze', locale: 'ka-Latn'),
    Sex::Female,                       // ISO/IEC 5218
    '1990-05',                         // partial dates: '1990', '1990-05', '1990-05-12', or null
    new Place('GE', city: 'Tbilisi'),  // ISO 3166 alpha-2, or a 4-letter ISO 3166-3 historical code
    parents: [$mother],
    recordedBy: 'clerk-3',
);

Persons::changeName($nino, new PersonName('Nino', 'Kapanadze'), NameChangeReason::Marriage, '2015-06-20');
Persons::recordDeath($nino, '2080', new Place('FR'));
```

Each call runs the lifecycle rules and the domain rules, stores one event, updates the row
in a single transaction, and then dispatches `PersonRegistered`, `PersonNameChanged`,
`PersonDied` or `PersonCorrected` after commit.

Rules: birth comes first and only once; nothing is definitely before birth; no events after
death; a name change must change the name. With partial dates, only definite violations are
rejected.

## Corrections

History is never edited. A correction is a new record that replaces the wrong one, and the
corrected history must still pass every rule:

```php
$born = $nino->lifecycleRecords()->where('type', Born::type())->first();
Persons::correct($nino, $born, new Born(new PersonName('Nino', 'Beridze'), Sex::Female, occurredOn: PartialDate::parse('1991-05')));

Persons::void($nino, $deathRecord, 'recorded for the wrong person');
$nino->history(asKnownOn: $lastYear);   // what the system knew then
```

## Queries

```php
Person::alive()->bornIn('GE')->bornBetween('1990-01-01', '1999-12-31')->get();

$nino->name();                    // current PersonName
$nino->nameOn('2015-03-01');      // name on a date (changes count once they definitely happened)
$nino->ageOn($date);              // AgeRange: exact for full dates, a range for partial ones
$nino->history();                 // events with corrections applied
```

## Duplicate check

At birth, the package computes a `duplicate_key` from the normalized family name, given name,
birth date, birth country and sex. The default `DuplicateDetector` looks up equal keys; bind
your own for fuzzy matching.

`config/persons.php` sets the behaviour on a match: `warn` (the default) registers the person
and dispatches `PossibleDuplicateDetected`; `reject` throws `PossibleDuplicate`. An operator
can override with `allowDuplicate: true`, and the override is logged.

## License

MIT. See [LICENSE](LICENSE).
