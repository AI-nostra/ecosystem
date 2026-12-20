<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments\Mappers;

use AiNostra\Documents\Models\Document;
use AiNostra\PartialDate\PartialDate;
use AiNostra\PersonDocuments\Contracts\DocumentEventMapper;
use AiNostra\Persons\LifeEvents\NameChanged;
use AiNostra\Persons\Models\Person;
use AiNostra\Persons\NameChangeReason;
use AiNostra\Persons\PersonName;

/**
 * Attributes: given_name, family_name, patronymic, reason, effective_on. Missing name
 * parts keep the current ones; the date defaults to the issue date.
 */
final class NameChangeCertificateMapper implements DocumentEventMapper
{
    public function roles(): array
    {
        return ['holder'];
    }

    public function map(Document $document, Person $person): NameChanged
    {
        $attributes = $document->attributes ?? [];
        $current = $person->name();
        $part = static fn (string $key, ?string $fallback): ?string => isset($attributes[$key]) && is_string($attributes[$key]) ? $attributes[$key] : $fallback;

        $name = new PersonName(
            $part('given_name', $current?->given),
            $part('family_name', $current?->family),
            $part('patronymic', $current?->patronymic),
            $current?->locale,
        );

        $reason = is_string($attributes['reason'] ?? null) ? NameChangeReason::tryFrom($attributes['reason']) : null;
        $effectiveOn = is_string($attributes['effective_on'] ?? null) ? PartialDate::parse($attributes['effective_on']) : $document->issued_on;

        return new NameChanged($name, $reason ?? NameChangeReason::Legal, $effectiveOn);
    }
}
