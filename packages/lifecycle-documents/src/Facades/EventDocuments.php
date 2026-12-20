<?php

declare(strict_types=1);

namespace AiNostra\LifecycleDocuments\Facades;

use AiNostra\LifecycleDocuments\EventDocumentLinker;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \AiNostra\LifecycleDocuments\Models\EventDocumentLink link(\AiNostra\Lifecycle\Models\EventRecord $record, \AiNostra\Documents\Models\Document $document, \AiNostra\LifecycleDocuments\LinkRole $role = \AiNostra\LifecycleDocuments\LinkRole::Proof, ?string $linkedBy = null)
 * @method static int unlink(\AiNostra\Lifecycle\Models\EventRecord $record, \AiNostra\Documents\Models\Document $document, ?string $reason = null, ?string $removedBy = null, ?\AiNostra\LifecycleDocuments\LinkRole $role = null)
 * @method static \AiNostra\LifecycleDocuments\Models\EventDocumentLink replace(\AiNostra\Lifecycle\Models\EventRecord $record, \AiNostra\Documents\Models\Document $wrong, \AiNostra\Documents\Models\Document $right, ?string $reason = null, ?string $by = null)
 * @method static \Illuminate\Database\Eloquent\Collection<int, \AiNostra\Documents\Models\Document> documentsFor(\AiNostra\Lifecycle\Models\EventRecord $record, ?\AiNostra\LifecycleDocuments\LinkRole $role = null)
 * @method static list<\AiNostra\Lifecycle\Models\EventRecord> eventsFor(\AiNostra\Documents\Models\Document $document, ?\AiNostra\LifecycleDocuments\LinkRole $role = null)
 * @method static \Illuminate\Database\Eloquent\Collection<int, \AiNostra\LifecycleDocuments\Models\EventDocumentLink> linksFor(\AiNostra\Lifecycle\Models\EventRecord $record, bool $withRemoved = false)
 *
 * @see EventDocumentLinker
 */
final class EventDocuments extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return EventDocumentLinker::class;
    }
}
