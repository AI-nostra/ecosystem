<?php

declare(strict_types=1);

namespace AiNostra\Persons\Duplicates;

use AiNostra\PartialDate\PartialDate;
use AiNostra\Persons\PersonName;
use AiNostra\Persons\Sex;

/**
 * sha256 of normalized family name, given name, birth date, birth country and sex. Equal
 * keys mean "probably the same person".
 */
final class DuplicateKey
{
    public static function for(PersonName $name, ?PartialDate $birthDate, ?string $birthCountry, Sex $sex): string
    {
        return hash('sha256', implode('|', [
            PersonName::normalize($name->family),
            PersonName::normalize($name->given),
            $birthDate?->toString() ?? '',
            strtoupper($birthCountry ?? ''),
            (string) $sex->value,
        ]));
    }
}
