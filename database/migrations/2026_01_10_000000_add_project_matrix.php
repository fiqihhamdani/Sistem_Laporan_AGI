<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->unsignedInteger('matrix_revision')->default(0);
        });

        Schema::create('program_fundings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('donor_id')->constrained()->restrictOnDelete();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->timestamps();
            $table->unique(['program_id', 'donor_id']);
        });

        Schema::create('program_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->string('regency', 120)->nullable();
            $table->string('district', 120)->nullable();
            $table->string('village', 120)->nullable();
            $table->string('details', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('program_pics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('role', 8);
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->unique(['program_id', 'role', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_pics');
        Schema::dropIfExists('program_locations');
        Schema::dropIfExists('program_fundings');
        Schema::table('programs', fn (Blueprint $table) => $table->dropColumn('matrix_revision'));
    }
};
