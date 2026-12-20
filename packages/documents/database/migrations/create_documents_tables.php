<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type', 64)->index();
            $table->string('number', 64)->nullable();
            $table->char('issuing_country', 2)->nullable();
            $table->string('issuer_type')->nullable();
            $table->string('issuer_id', 64)->nullable();
            $table->string('issuer_name')->nullable();
            $table->partialDate('issued_on', nullable: true);
            $table->validity('valid_from', 'expires_on');
            $table->string('status', 32)->index();
            $table->date('suspended_until')->nullable();
            $table->string('status_reason')->nullable();
            $table->json('attributes')->nullable();
            $table->timestamps();

            $table->index(['issuer_type', 'issuer_id']);
            $table->index(['type', 'issuing_country', 'number']);
        });

        Schema::create('document_subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('document_id')->constrained('documents')->cascadeOnDelete();
            $table->string('subject_type');
            $table->string('subject_id', 64);
            $table->string('role', 32);
            $table->timestamps();

            $table->unique(['document_id', 'subject_type', 'subject_id', 'role']);
            $table->index(['subject_type', 'subject_id', 'role']);
        });

        Schema::create('document_entitlements', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('document_id')->constrained('documents')->cascadeOnDelete();
            $table->string('code', 32);
            $table->validity();
            $table->json('conditions')->nullable();
            $table->string('status', 16);
            $table->timestamps();

            $table->unique(['document_id', 'code']);
        });

        Schema::create('document_relations', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignUuid('related_document_id')->constrained('documents')->cascadeOnDelete();
            $table->string('type', 32);
            $table->timestamps();

            $table->unique(['document_id', 'related_document_id', 'type']);
        });

        Schema::create('document_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('document_id')->constrained('documents')->cascadeOnDelete();
            $table->string('disk', 64);
            $table->string('path');
            $table->string('name');
            $table->string('mime_type', 128)->nullable();
            $table->unsignedBigInteger('size');
            $table->char('checksum', 64);
            $table->boolean('encrypted')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_files');
        Schema::dropIfExists('document_relations');
        Schema::dropIfExists('document_entitlements');
        Schema::dropIfExists('document_subjects');
        Schema::dropIfExists('documents');
    }
};
