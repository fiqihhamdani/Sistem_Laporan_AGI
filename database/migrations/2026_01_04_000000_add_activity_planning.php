<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->date('scheduled_until')->nullable();
        });

        Schema::create('activity_user', function (Blueprint $table) {
            $table->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('proposed_on')->nullable();
            $table->date('proposed_until')->nullable();
            $table->primary(['activity_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_user');
        Schema::table('activities', fn (Blueprint $table) => $table->dropColumn('scheduled_until'));
    }
};
