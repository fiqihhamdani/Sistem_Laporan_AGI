<?php

namespace App\Services;

use Illuminate\Support\Collection;

class MonitoringProgress
{
    public const APPROVAL_LABELS = [
        'documents' => 'Kelengkapan atau perbaikan dokumen',
        'program' => 'Menunggu Manager Program',
        'mel' => 'Menunggu Manager MEL',
        'director' => 'Menunggu Direktur Eksekutif',
        'approved' => 'Persetujuan akhir selesai',
    ];

    public function summarize(Collection $programs): array
    {
        $documents = [
            'before' => ['approved' => 0, 'total' => 0],
            'after' => ['approved' => 0, 'total' => 0],
        ];
        $approvals = array_fill_keys(array_keys(self::APPROVAL_LABELS), 0);

        foreach ($programs as $program) {
            foreach ($program->activities as $activity) {
                foreach ($activity->stages as $stage) {
                    $documents[$stage->phase]['approved'] += $stage->approvedCount();
                    $documents[$stage->phase]['total'] += $stage->documents->count();

                    if ($stage->isActive()) {
                        $position = match ($stage->state) {
                            'approved' => 'approved',
                            'mel' => 'mel',
                            'director' => 'director',
                            default => $stage->readyForFinal() ? 'program' : 'documents',
                        };
                        $approvals[$position]++;
                    }
                }
            }
        }

        return compact('documents', 'approvals');
    }
}
