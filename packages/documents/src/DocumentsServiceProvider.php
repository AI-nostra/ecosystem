<?php

declare(strict_types=1);

namespace AiNostra\Documents;

use AiNostra\Documents\Console\ExpireCommand;
use AiNostra\Documents\Contracts\DocumentStorage;
use AiNostra\Documents\Files\FilesystemStorage;
use AiNostra\Documents\Models\Document;
use AiNostra\Documents\Types\DocumentTypeRegistry;
use AiNostra\Verification\Verifier;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Support\ServiceProvider;

final class DocumentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/documents.php', 'documents');

        $this->app->singleton(DocumentTypeRegistry::class);
        $this->app->singleton(DocumentManager::class);

        $this->app->bind(DocumentStorage::class, static function (Container $app): FilesystemStorage {
            $config = $app->make(Repository::class);

            return new FilesystemStorage(
                $app->make(Filesystems::class),
                $app->make(StringEncrypter::class),
                (string) $config->get('documents.files.disk', 'local'),
                (string) $config->get('documents.files.path', 'documents'),
                (bool) $config->get('documents.files.encrypt_sensitive', true),
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/documents.php' => config_path('documents.php')], 'documents-config');
        $this->publishesMigrations([__DIR__.'/../database/migrations' => database_path('migrations')], 'documents-migrations');

        $this->callAfterResolving(Verifier::class, static function (Verifier $verifier): void {
            $verifier->verifiable(Document::class);
        });

        if ($this->app->runningInConsole()) {
            $this->commands([ExpireCommand::class]);
        }
    }
}
