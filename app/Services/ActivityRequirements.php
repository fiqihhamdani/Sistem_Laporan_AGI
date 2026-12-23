<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Document;

class ActivityRequirements
{
    public const DEFAULTS = [
        'before' => [
            ['name' => 'Itinerary', 'kind' => 'program', 'submission_type' => Document::ITINERARY],
            ['name' => 'ToR', 'kind' => 'program'],
            ['name' => 'Undangan', 'kind' => 'program'],
            ['name' => 'PJUM', 'kind' => 'finance'],
        ],
        'after' => [
            ['name' => 'Laporan Hasil Kegiatan', 'kind' => 'program', 'submission_type' => Document::RESULTS],
            ['name' => 'Absensi', 'kind' => 'program'],
            ['name' => 'Dokumentasi', 'kind' => 'program', 'submission_type' => Document::PHOTOS],
            ['name' => 'Catatan Lapangan atau Notulensi', 'kind' => 'program', 'submission_type' => Document::FIELD_NOTES],
            ['name' => 'Realisasi Biaya dan Bukti', 'kind' => 'finance', 'submission_type' => Document::REALIZATION],
        ],
    ];

    public function initialize(Activity $activity): void
    {
        foreach (self::DEFAULTS as $phase => $requirements) {
            $activity->stages()->create(['phase' => $phase, 'requires_director' => true])->documents()->createMany($requirements);
        }
    }
}
