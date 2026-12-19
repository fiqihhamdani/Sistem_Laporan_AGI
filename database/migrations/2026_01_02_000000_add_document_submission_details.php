<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('submission_type', 24)->nullable();
        });

        Schema::table('document_versions', function (Blueprint $table) {
            $table->string('urgency', 12)->nullable();
            $table->text('urgency_note')->nullable();
        });

        Schema::create('document_version_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_version_id')->constrained()->restrictOnDelete();
            $table->string('path');
            $table->string('filename');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_version_attachments');

        Schema::table('document_versions', fn (Blueprint $table) => $table->dropColumn(['urgency', 'urgency_note']));
        Schema::table('documents', fn (Blueprint $table) => $table->dropColumn('submission_type'));
    }
};
