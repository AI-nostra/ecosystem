<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments\Facades;

use AiNostra\PersonDocuments\PersonDocumentBridge;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \AiNostra\PersonDocuments\Contracts\DocumentEventMapper|null mapperFor(string $documentType)
 * @method static void handle(\AiNostra\Documents\Models\Document $document)
 * @method static \AiNostra\Lifecycle\Models\EventRecord accept(\AiNostra\PersonDocuments\Events\LifeEventProposed $proposal, ?string $acceptedBy = null)
 *
 * @see PersonDocumentBridge
 */
final class PersonDocuments extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PersonDocumentBridge::class;
    }
}
