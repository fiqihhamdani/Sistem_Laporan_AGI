<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('program_user', function (Blueprint $table) {
            $table->string('coordination_note', 500)->nullable();
        });

        DB::table('program_pics')->where('role', 'koord')->chunkById(200, function ($pics) {
            foreach ($pics as $pic) {
                $coordinators = DB::table('program_user')->join('users', 'users.id', '=', 'program_user.user_id')
                    ->where('program_user.program_id', $pic->program_id)
                    ->where('users.active', true)
                    ->whereIn('users.role', ['lead', 'program'])->pluck('users.id');

                if ($coordinators->contains($pic->user_id)) {
                    DB::table('program_user')->where('program_id', $pic->program_id)->where('user_id', $pic->user_id)
                        ->update(['coordination_note' => $pic->note]);
                } elseif ($coordinators->isEmpty() && DB::table('users')->where('id', $pic->user_id)
                    ->where('active', true)->whereIn('role', ['lead', 'program'])->exists()) {
                    DB::table('program_user')->insertOrIgnore([
                        'program_id' => $pic->program_id,
                        'user_id' => $pic->user_id,
                        'coordination_note' => $pic->note,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('program_user', fn (Blueprint $table) => $table->dropColumn('coordination_note'));
    }
};
