<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments\Tests;

use AiNostra\Documents\DocumentsServiceProvider;
use AiNostra\Lifecycle\LifecycleServiceProvider;
use AiNostra\LifecycleDocuments\LifecycleDocumentsServiceProvider;
use AiNostra\PartialDate\PartialDateServiceProvider;
use AiNostra\Periods\PeriodsServiceProvider;
use AiNostra\PersonDocuments\PersonDocumentsServiceProvider;
use AiNostra\Persons\PersonsServiceProvider;
use AiNostra\Verification\VerificationServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            PartialDateServiceProvider::class,
            PeriodsServiceProvider::class,
            LifecycleServiceProvider::class,
            VerificationServiceProvider::class,
            DocumentsServiceProvider::class,
            PersonsServiceProvider::class,
            LifecycleDocumentsServiceProvider::class,
            PersonDocumentsServiceProvider::class,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $packages = __DIR__.'/../..';
        (require $packages.'/verification/database/migrations/create_verifications_table.php')->up();
        (require $packages.'/documents/database/migrations/create_documents_tables.php')->up();
        (require $packages.'/persons/database/migrations/create_persons_tables.php')->up();
        (require $packages.'/lifecycle-documents/database/migrations/create_event_document_links_table.php')->up();
    }
}
