<?php

declare(strict_types=1);

namespace AiNostra\Documents\Tests;

use AiNostra\Documents\DocumentsServiceProvider;
use AiNostra\Documents\Facades\Documents;
use AiNostra\Documents\Tests\Fixtures\PassportAttributes;
use AiNostra\Documents\Types\DocumentCategory;
use AiNostra\Documents\Types\DocumentType;
use AiNostra\Documents\Types\Sensitivity;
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
            VerificationServiceProvider::class,
            DocumentsServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    }

    protected function setUp(): void
    {
        parent::setUp();

        (require __DIR__.'/../../verification/database/migrations/create_verifications_table.php')->up();
        (require __DIR__.'/../database/migrations/create_documents_tables.php')->up();

        Schema::create('people', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name');
        });

        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });

        Documents::types()->register(
            DocumentType::make('ge.id_card', 'ID card', DocumentCategory::Identity)
                ->country('ge')->defaultValidity('P10Y')->oneInForcePerHolder()
        );
        Documents::types()->register(
            DocumentType::make('ge.passport', 'Passport', DocumentCategory::Travel)
                ->country('GE')->defaultValidity('P10Y')->schema(PassportAttributes::class)
        );
        Documents::types()->register(
            DocumentType::make('ge.driving_licence', 'Driving licence', DocumentCategory::Driving)
                ->country('GE')->entitlements(['A', 'B', 'C', 'D', 'BE'])
        );
        Documents::types()->register(
            DocumentType::make('criminal_record', 'Criminal record certificate', DocumentCategory::Legal)
                ->sensitivity(Sensitivity::Sensitive)
        );
        Documents::types()->register(DocumentType::make('birth_certificate', 'Birth certificate', DocumentCategory::CivilStatus));
    }
}
