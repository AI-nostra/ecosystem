<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments\Events;

use AiNostra\Documents\Models\Document;
use AiNostra\Lifecycle\Contracts\LifecycleEvent;
use AiNostra\Persons\Models\Person;

/**
 * A document implies a life event for a person. Accept it with
 * PersonDocuments::accept($proposal), or ignore it.
 */
final readonly class LifeEventProposed
{
    public function __construct(
        public Person $person,
        public LifecycleEvent $event,
        public Document $document,
    ) {}
}
