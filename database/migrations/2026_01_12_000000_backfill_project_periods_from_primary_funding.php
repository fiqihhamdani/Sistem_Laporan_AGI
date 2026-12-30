<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('programs')->join('program_fundings', function ($join) {
            $join->on('program_fundings.program_id', '=', 'programs.id')
                ->on('program_fundings.donor_id', '=', 'programs.donor_id');
        })->whereNull('programs.starts_on')
            ->whereNull('programs.ends_on')
            ->whereNotNull('program_fundings.starts_on')
            ->whereColumn('program_fundings.ends_on', '>=', 'program_fundings.starts_on')
            ->select('programs.id', 'program_fundings.starts_on', 'program_fundings.ends_on')
            ->chunkById(200, function ($projects) {
                foreach ($projects as $project) {
                    DB::table('programs')->where('id', $project->id)
                        ->whereNull('starts_on')->whereNull('ends_on')
                        ->update(['starts_on' => $project->starts_on, 'ends_on' => $project->ends_on]);
                }
            }, 'programs.id', 'id');
    }

    public function down(): void
    {
        // Retain the dates on each project, including any edits made after the backfill.
    }
};
