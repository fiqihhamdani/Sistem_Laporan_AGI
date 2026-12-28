<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('stages')->where('state', 'mel')->chunkById(100, function ($stages) {
            foreach ($stages as $stage) {
                $decision = DB::table('stage_decisions')->where('stage_id', $stage->id)->latest('id')->first();
                $documents = DB::table('documents')->where('stage_id', $stage->id);
                $active = $stage->phase === 'before'
                    || DB::table('activities')->where('id', $stage->activity_id)->whereNotNull('ended_at')->exists();
                $complete = ($documents->exists() || $stage->no_documents)
                    && (clone $documents)->where('state', '!=', 'approved')->doesntExist();
                $state = 'open';
                if ($active && $complete && $decision?->decision === 'approve' && $decision->actor_role === 'program') {
                    $state = $stage->requires_director ? 'director' : 'approved';
                }

                DB::table('stages')->where('id', $stage->id)->where('state', 'mel')->update(['state' => $state]);
            }
        });
    }

    public function down(): void
    {
        // Riwayat tidak membedakan keputusan sebelum dan sesudah migrasi ini.
        // Jangan batalkan pengesahan atau buka kembali kegiatan yang sudah selesai.
    }
};
