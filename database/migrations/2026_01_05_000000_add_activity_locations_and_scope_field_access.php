<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->string('village', 180)->nullable();
            $table->string('regency', 180)->nullable();
        });

        Schema::table('activity_user', function (Blueprint $table) {
            $table->boolean('legacy_access')->default(false);
        });

        // Keep existing access without treating program assignments as selected activity teams.
        $legacyAssignments = DB::table('activities')
            ->join('program_user', 'program_user.program_id', '=', 'activities.program_id')
            ->join('users', 'users.id', '=', 'program_user.user_id')
            ->leftJoin('activity_user as existing', fn ($join) => $join
                ->on('existing.activity_id', '=', 'activities.id')
                ->on('existing.user_id', '=', 'program_user.user_id'))
            ->where('users.role', 'field')
            ->whereNull('existing.activity_id')
            ->select('activities.id', 'program_user.user_id')->selectRaw('1');

        DB::table('activity_user')->insertUsing(['activity_id', 'user_id', 'legacy_access'], $legacyAssignments);
    }

    public function down(): void
    {
        DB::table('activity_user')->where('legacy_access', true)->delete();
        Schema::table('activity_user', fn (Blueprint $table) => $table->dropColumn('legacy_access'));
        Schema::table('activities', fn (Blueprint $table) => $table->dropColumn(['village', 'regency']));
    }
};
