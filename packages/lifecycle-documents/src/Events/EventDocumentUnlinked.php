<?php

declare(strict_types=1);

namespace AiNostra\LifecycleDocuments\Events;

use AiNostra\LifecycleDocuments\Models\EventDocumentLink;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class EventDocumentUnlinked implements ShouldDispatchAfterCommit
{
    public function __construct(
        public EventDocumentLink $link,
    ) {}
}
