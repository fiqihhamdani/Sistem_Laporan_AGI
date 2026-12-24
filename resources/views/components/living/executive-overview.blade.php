@props(['executive', 'visualization', 'queueCounts', 'queueScope', 'selectedProgram', 'programCount', 'activityCount'])
@php
    $total = array_sum(array_column($visualization['documents'], 'total'));
    $approved = array_sum(array_column($visualization['documents'], 'approved'));
    $approvals = $visualization['approvals'];
    $directorCount = $approvals['director'];
    $revisionCount = $executive['revisionCount'];
    $queueUrl = fn (?string $filter = null) => route('dashboard', $queueScope + ($filter ? ['antrean' => $filter] : [])).'#tindak-lanjut';
    $rows = [
        ['Pengesahan Direktur', $directorCount],
        ['Laporan diajukan', $executive['reportCount']],
        ['Tahap menunggu keputusan', $approvals['program'] + $approvals['mel'] + $directorCount],
        ['Dokumen perlu revisi', $revisionCount],
    ];
    $ratio = $total ? ['label' => 'Kelengkapan dokumen', 'value' => $approved, 'max' => $total, 'unit' => 'dokumen disetujui'] : null;
    [$value, $metric, $label, $leadUrl] = match (true) {
        $directorCount > 0 => [$directorCount, 'tahap menunggu pengesahan Anda', 'Tinjau pengesahan', $queueUrl('director')],
        $revisionCount > 0 => [$revisionCount, 'dokumen perlu revisi', 'Lihat revisi', $queueUrl('revision')],
        $queueCounts['pending'] > 0 => [$queueCounts['pending'], 'dokumen menunggu pemeriksaan', 'Lihat pemeriksaan', $queueUrl('pending')],
        default => [$queueCounts['all'], 'tindak lanjut dalam antrean', 'Buka antrean', $queueUrl()],
    };
@endphp
<x-cinematic.overview :role="auth()->user()->role->label()" heading="Dasbor pelaporan"
    :scope-label="($selectedProgram?->name ?? $programCount.' program').' · '.$activityCount.' kegiatan'"
    :$value :$metric :$rows summary-title="Ringkasan pelaporan" :$ratio>
    <a class="button primary" href="{{ $leadUrl }}">{{ $label }} <x-icon name="arrow" :size="17" /></a>
    <a class="button secondary" href="#alur-pelaporan">Alur pelaporan <x-icon name="down" :size="17" /></a>
</x-cinematic.overview>
