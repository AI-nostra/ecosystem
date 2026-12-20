<?php

declare(strict_types=1);

namespace AiNostra\Persons\Duplicates;

use AiNostra\PartialDate\PartialDate;
use AiNostra\Persons\Models\Person;
use AiNostra\Persons\PersonName;
use AiNostra\Persons\Place;
use AiNostra\Persons\Sex;
use Illuminate\Database\Eloquent\Collection;

final class KeyDuplicateDetector implements DuplicateDetector
{
    public function find(PersonName $name, Sex $sex, ?PartialDate $birthDate, ?Place $birthPlace): Collection
    {
        return Person::query()
            ->where('duplicate_key', DuplicateKey::for($name, $birthDate, $birthPlace?->country, $sex))
            ->get();
    }
}
