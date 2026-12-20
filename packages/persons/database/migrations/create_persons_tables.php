<?php

declare(strict_types=1);

use AiNostra\Lifecycle\LifecycleTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Current state only: rebuilt from person_events with `php artisan lifecycle:rebuild`.
        Schema::create('persons', function (Blueprint $table): void {
            $table->uuid('id')->primary(); // UUID v7, time-ordered
            $table->string('given_name')->nullable();
            $table->string('family_name')->nullable();
            $table->string('patronymic')->nullable();
            $table->string('name_locale', 16)->nullable();
            $table->unsignedTinyInteger('sex')->default(0);
            $table->partialDate('birth_date', nullable: true);
            $table->string('birth_country', 4)->nullable()->index();
            $table->string('birth_region')->nullable();
            $table->string('birth_city')->nullable();
            $table->boolean('is_deceased')->default(false)->index();
            $table->partialDate('died_on', nullable: true);
            $table->char('duplicate_key', 64)->nullable()->index();
            $table->timestamps();
        });

        LifecycleTable::create('person_events', 'person_id', references: 'persons');
    }

    public function down(): void
    {
        LifecycleTable::drop('person_events');
        Schema::dropIfExists('persons');
    }
};
