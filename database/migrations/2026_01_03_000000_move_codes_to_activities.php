<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->string('code', 32)->nullable()->change();
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->string('code', 32)->nullable();
        });

        DB::table('activities')->select('id')->chunkById(500, function ($activities) {
            foreach ($activities as $activity) {
                DB::table('activities')->where('id', $activity->id)->update(['code' => 'KEG-'.$activity->id]);
            }
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->string('code', 32)->change();
            $table->unique(['code', 'program_id']);
        });
    }

    public function down(): void
    {
        DB::table('programs')->whereNull('code')->select('id')->chunkById(500, function ($programs) {
            foreach ($programs as $program) {
                $base = 'PROGRAM-'.$program->id;
                $code = $base;
                $suffix = 1;
                while (DB::table('programs')->where('code', $code)->exists()) {
                    $code = $base.'-'.$suffix++;
                }

                DB::table('programs')->where('id', $program->id)->update(['code' => $code]);
            }
        });

        Schema::table('programs', function (Blueprint $table) {
            $table->string('code', 32)->change();
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->dropUnique(['code', 'program_id']);
            $table->dropColumn('code');
        });
    }
};
