<?php

declare(strict_types=1);

namespace AiNostra\Documents\Events;

use AiNostra\Documents\Models\Document;

/**
 * Dispatched by documents:expire when a document expires in one of the configured numbers
 * of days. Listen to it to send reminders.
 */
final readonly class DocumentExpiring
{
    public function __construct(
        public Document $document,
        public int $daysLeft,
    ) {}
}
