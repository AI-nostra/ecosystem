<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments\Mappers;

use AiNostra\Documents\Models\Document;
use AiNostra\PartialDate\PartialDate;
use AiNostra\PersonDocuments\Contracts\DocumentEventMapper;
use AiNostra\Persons\LifeEvents\Died;
use AiNostra\Persons\Models\Person;
use AiNostra\Persons\Place;

/**
 * Attributes: died_on (partial date), place_country, place_region, place_city.
 */
final class DeathCertificateMapper implements DocumentEventMapper
{
    public function roles(): array
    {
        return ['deceased', 'holder'];
    }

    public function map(Document $document, Person $person): Died
    {
        $attributes = $document->attributes ?? [];
        $string = static fn (string $key): ?string => isset($attributes[$key]) && is_string($attributes[$key]) ? $attributes[$key] : null;

        $country = $string('place_country');
        $place = $country === null ? null : new Place($country, $string('place_region'), $string('place_city'));
        $diedOn = $string('died_on');

        return new Died($place, $diedOn === null ? null : PartialDate::parse($diedOn));
    }
}
