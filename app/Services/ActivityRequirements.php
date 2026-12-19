<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Document;

class ActivityRequirements
{
    public const DEFAULTS = [
        'before' => [
            ['name' => 'ToR', 'kind' => 'program'],
            ['name' => 'Berita Acara', 'kind' => 'program'],
            ['name' => 'PJUM', 'kind' => 'finance'],
        ],
        'after' => [
            ['name' => 'Absensi', 'kind' => 'program'],
            ['name' => 'Dokumentasi', 'kind' => 'program', 'submission_type' => Document::PHOTOS],
            ['name' => 'Rencana Tindak Lanjut', 'kind' => 'program', 'submission_type' => Document::FOLLOW_UP],
        ],
    ];

    public function initialize(Activity $activity): void
    {
        foreach (self::DEFAULTS as $phase => $requirements) {
            $activity->stages()->create(['phase' => $phase])->documents()->createMany($requirements);
        }
    }
}
