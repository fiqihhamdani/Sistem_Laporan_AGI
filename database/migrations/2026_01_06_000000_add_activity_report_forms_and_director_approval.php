<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stages', function (Blueprint $table) {
            $table->enum('state', ['open', 'returned', 'mel', 'approved', 'director'])->default('open')->change();
            $table->boolean('requires_director')->default(false);
        });

        Schema::table('document_versions', function (Blueprint $table) {
            $table->json('form_data')->nullable();
        });

        Schema::create('document_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('form_data');
            $table->timestamps();
            $table->unique(['document_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_drafts');
        Schema::table('document_versions', fn (Blueprint $table) => $table->dropColumn('form_data'));

        DB::table('stages')->where('state', 'director')->update(['state' => 'mel']);
        Schema::table('stages', function (Blueprint $table) {
            $table->enum('state', ['open', 'returned', 'mel', 'approved'])->default('open')->change();
            $table->dropColumn('requires_director');
        });
    }
};
