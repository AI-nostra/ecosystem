<?php

declare(strict_types=1);

namespace AiNostra\LifecycleDocuments;

use AiNostra\Documents\Models\Document;
use AiNostra\Lifecycle\Models\EventRecord;
use AiNostra\LifecycleDocuments\Models\EventDocumentLink;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\ServiceProvider;

/**
 * Connects lifecycle and documents without either knowing: adds relations to both models
 * at runtime and owns the link table.
 */
final class LifecycleDocumentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(EventDocumentLinker::class);
    }

    public function boot(): void
    {
        $this->publishesMigrations([__DIR__.'/../database/migrations' => database_path('migrations')], 'lifecycle-documents-migrations');

        // $document->eventLinks: every active link to a life event
        Document::resolveRelationUsing('eventLinks', static fn (Document $document): HasMany => $document
            ->hasMany(EventDocumentLink::class)
            ->whereNull('removed_at'));

        // $record->documentLinks: the active links of one event record
        EventRecord::resolveRelationUsing('documentLinks', static fn (EventRecord $record): HasMany => $record
            ->hasMany(EventDocumentLink::class, 'event_id')
            ->where('event_table', $record->getTable())
            ->whereNull('removed_at'));
    }
}
