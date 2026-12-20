<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments;

use AiNostra\Documents\DocumentManager;
use AiNostra\Documents\Events\DocumentActivated;
use AiNostra\Documents\Types\DocumentTypeRegistry;
use AiNostra\Persons\Models\Person;
use AiNostra\Verification\Verifier;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;

/**
 * Connects persons and documents: registers the person document catalog and adapters,
 * and turns activated documents into life events.
 */
final class PersonDocumentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/person-documents.php', 'person-documents');

        $this->app->singleton(PersonDocumentBridge::class);
        $this->app->singleton(PersonAdapter::class);
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/person-documents.php' => config_path('person-documents.php')], 'person-documents-config');

        $this->callAfterResolving(DocumentTypeRegistry::class, static function (DocumentTypeRegistry $types): void {
            PersonDocumentTypes::register($types);
        });

        $this->callAfterResolving(DocumentManager::class, function (DocumentManager $documents): void {
            $documents->adapter(Person::class, $this->app->make(PersonAdapter::class));
        });

        $this->callAfterResolving(Verifier::class, function (Verifier $verifier): void {
            $verifier->verifiable(Person::class, $this->app->make(PersonAdapter::class));
        });

        $this->app->make(Dispatcher::class)->listen(DocumentActivated::class, function (DocumentActivated $event): void {
            $this->app->make(PersonDocumentBridge::class)->handle($event->document);
        });
    }
}
