<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments\Events;

use AiNostra\Documents\Models\Document;
use AiNostra\Lifecycle\Models\EventRecord;
use AiNostra\Persons\Models\Person;

/**
 * A life event was recorded (or an existing one linked) because of a document.
 */
final readonly class LifeEventRecordedFromDocument
{
    public function __construct(
        public Person $person,
        public EventRecord $record,
        public Document $document,
    ) {}
}
