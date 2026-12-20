<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments\Events;

use AiNostra\Documents\Models\Document;
use AiNostra\Lifecycle\Contracts\LifecycleEvent;
use AiNostra\Lifecycle\Exceptions\LifecycleViolation;
use AiNostra\Persons\Models\Person;

/**
 * In "create" mode, the event a document implied broke a lifecycle rule (e.g. a death
 * certificate for a person already recorded as dead). Nothing was recorded.
 */
final readonly class LifeEventRejected
{
    public function __construct(
        public Person $person,
        public LifecycleEvent $event,
        public Document $document,
        public LifecycleViolation $violation,
    ) {}
}
