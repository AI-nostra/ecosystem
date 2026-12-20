<?php

declare(strict_types=1);

namespace AiNostra\LifecycleDocuments\Tests;

use AiNostra\Documents\DocumentsServiceProvider;
use AiNostra\Documents\Facades\Documents;
use AiNostra\Documents\Types\DocumentType;
use AiNostra\Lifecycle\Facades\Lifecycle;
use AiNostra\Lifecycle\LifecycleServiceProvider;
use AiNostra\Lifecycle\LifecycleTable;
use AiNostra\LifecycleDocuments\LifecycleDocumentsServiceProvider;
use AiNostra\LifecycleDocuments\Tests\Fixtures\Launched;
use AiNostra\LifecycleDocuments\Tests\Fixtures\Scrapped;
use AiNostra\LifecycleDocuments\Tests\Fixtures\Vessel;
use AiNostra\LifecycleDocuments\Tests\Fixtures\VesselProjector;
use AiNostra\PartialDate\PartialDateServiceProvider;
use AiNostra\Periods\PeriodsServiceProvider;
use AiNostra\Verification\VerificationServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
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
            LifecycleDocumentsServiceProvider::class,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        (require __DIR__.'/../../verification/database/migrations/create_verifications_table.php')->up();
        (require __DIR__.'/../../documents/database/migrations/create_documents_tables.php')->up();
        (require __DIR__.'/../database/migrations/create_event_document_links_table.php')->up();

        Schema::create('vessels', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name')->nullable();
            $table->boolean('afloat')->default(true);
            $table->timestamps();
        });
        LifecycleTable::create('vessel_events', 'vessel_id', references: 'vessels');

        Lifecycle::subject(Vessel::class)->events([Launched::class, Scrapped::class])->projector(VesselProjector::class);

        Documents::types()->register(DocumentType::make('launch_certificate', 'Launch certificate'));
        Documents::types()->register(DocumentType::make('scrapping_certificate', 'Scrapping certificate'));
    }
}
