<?php

declare(strict_types=1);

namespace AiNostra\Documents\Events;

use AiNostra\Documents\Models\Document;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class DocumentReplaced implements ShouldDispatchAfterCommit
{
    public function __construct(
        public Document $document,
        public Document $replacement,
    ) {}
}
