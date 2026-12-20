<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_document_links', function (Blueprint $table): void {
            $table->id();
            $table->string('event_table', 64);          // the lifecycle events table, e.g. person_events
            $table->unsignedBigInteger('event_id');      // the event record in that table
            $table->foreignUuid('document_id')->constrained('documents')->cascadeOnDelete();
            $table->string('role', 16);                  // proof, supporting, source
            $table->string('linked_by')->nullable();
            $table->timestamp('removed_at')->nullable(); // removed links stay for history
            $table->string('removed_by')->nullable();
            $table->string('removal_reason')->nullable();
            $table->timestamps();

            $table->index(['event_table', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_document_links');
    }
};
