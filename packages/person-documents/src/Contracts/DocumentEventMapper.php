<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments\Contracts;

use AiNostra\Documents\Models\Document;
use AiNostra\Lifecycle\Contracts\LifecycleEvent;
use AiNostra\Lifecycle\Models\EventRecord;
use AiNostra\Persons\Models\Person;

/**
 * Turns a document into the life event it proves, for one person subject.
 */
interface DocumentEventMapper
{
    /**
     * Subject roles the mapping applies to, e.g. ["deceased", "holder"].
     *
     * @return list<string>
     */
    public function roles(): array;

    /**
     * A new event to record, an existing record to link (a birth certificate proves the
     * Birth already recorded), or null when the document implies nothing for this person.
     */
    public function map(Document $document, Person $person): LifecycleEvent|EventRecord|null;
}
