<?php

declare(strict_types=1);

namespace AiNostra\Persons\Duplicates;

use AiNostra\PartialDate\PartialDate;
use AiNostra\Persons\Models\Person;
use AiNostra\Persons\PersonName;
use AiNostra\Persons\Place;
use AiNostra\Persons\Sex;
use Illuminate\Database\Eloquent\Collection;

/**
 * Finds people who may be the person about to be registered. The default compares
 * duplicate keys; an identity-resolution package can bind fuzzy scoring instead.
 */
interface DuplicateDetector
{
    /**
     * @return Collection<int, Person>
     */
    public function find(PersonName $name, Sex $sex, ?PartialDate $birthDate, ?Place $birthPlace): Collection;
}
