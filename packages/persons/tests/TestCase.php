<?php

declare(strict_types=1);

namespace AiNostra\Persons\Tests;

use AiNostra\Lifecycle\LifecycleServiceProvider;
use AiNostra\PartialDate\PartialDateServiceProvider;
use AiNostra\Persons\PersonsServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [PartialDateServiceProvider::class, LifecycleServiceProvider::class, PersonsServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();

        (require __DIR__.'/../database/migrations/create_persons_tables.php')->up();
    }
}
