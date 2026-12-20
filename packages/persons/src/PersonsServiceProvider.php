<?php

declare(strict_types=1);

namespace AiNostra\Persons;

use AiNostra\Lifecycle\LifecycleRegistry;
use AiNostra\Persons\Duplicates\DuplicateDetector;
use AiNostra\Persons\Duplicates\KeyDuplicateDetector;
use AiNostra\Persons\LifeEvents\Born;
use AiNostra\Persons\LifeEvents\Died;
use AiNostra\Persons\LifeEvents\NameChanged;
use AiNostra\Persons\Models\Person;
use Illuminate\Support\ServiceProvider;

final class PersonsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/persons.php', 'persons');

        $this->app->bindIf(DuplicateDetector::class, KeyDuplicateDetector::class);
        $this->app->singleton(PersonRegistry::class);
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/persons.php' => config_path('persons.php')], 'persons-config');
        $this->publishesMigrations([__DIR__.'/../database/migrations' => database_path('migrations')], 'persons-migrations');

        $this->callAfterResolving(LifecycleRegistry::class, static function (LifecycleRegistry $lifecycle): void {
            $lifecycle->subject(Person::class)
                ->events([Born::class, NameChanged::class, Died::class])
                ->projector(PersonProjector::class)
                ->table('person_events')
                ->foreignKey('person_id');
        });
    }
}
