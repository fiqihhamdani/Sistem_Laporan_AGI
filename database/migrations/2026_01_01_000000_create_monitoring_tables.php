<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 12)->default('field');
            $table->boolean('active')->default(true);
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('program_user', function (Blueprint $table) {
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['program_id', 'user_id']);
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->string('name', 180);
            $table->string('location', 180)->nullable();
            $table->date('scheduled_on')->nullable();
            $table->date('deadline')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained()->restrictOnDelete();
            $table->enum('phase', ['before', 'after']);
            $table->enum('state', ['open', 'returned', 'mel', 'approved'])->default('open');
            $table->boolean('no_documents')->default(false);
            $table->timestamps();
            $table->unique(['activity_id', 'phase']);
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_id')->constrained()->restrictOnDelete();
            $table->string('name', 160);
            $table->enum('kind', ['program', 'finance']);
            $table->enum('state', ['missing', 'pending', 'revision', 'approved'])->default('missing');
            $table->date('deadline')->nullable();
            $table->text('revision_note')->nullable();
            $table->timestamps();
            $table->unique(['stage_id', 'name']);
        });

        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->string('path');
            $table->string('filename');
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->string('submitter_name');
            $table->timestamps();
            $table->unique(['document_id', 'number']);
        });

        Schema::create('document_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_version_id')->constrained()->restrictOnDelete();
            $this->decision($table);
            $table->unique('document_version_id');
        });

        Schema::create('stage_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_id')->constrained()->restrictOnDelete();
            $this->decision($table);
            $table->json('document_names')->nullable();
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('upload_limit_mb')->default(10);
            $table->timestamps();
        });
    }

    private function decision(Blueprint $table): void
    {
        $table->foreignId('user_id')->constrained()->restrictOnDelete();
        $table->string('actor_name');
        $table->string('actor_role', 12);
        $table->string('decision', 12);
        $table->text('note')->nullable();
        $table->timestamps();
    }

    public function down(): void
    {
        foreach (['system_settings', 'stage_decisions', 'document_reviews', 'document_versions',
            'documents', 'stages', 'activities', 'program_user', 'programs'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'active']));
    }
};
