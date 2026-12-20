<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments\Mappers;

use AiNostra\Documents\Models\Document;
use AiNostra\Lifecycle\Models\EventRecord;
use AiNostra\PersonDocuments\Contracts\DocumentEventMapper;
use AiNostra\Persons\Models\Person;

/**
 * A person exists only through their Birth event, so a birth certificate proves that
 * existing record (the effective one, after corrections).
 */
final class BirthCertificateMapper implements DocumentEventMapper
{
    public function roles(): array
    {
        return ['child', 'holder'];
    }

    public function map(Document $document, Person $person): ?EventRecord
    {
        return $person->history()->start()?->record;
    }
}
