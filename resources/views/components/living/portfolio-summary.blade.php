@props(['counts', 'visualization', 'scope'])
@php
    $total = array_sum($counts);
    $documents = collect($visualization['documents']);
    $pendingDocuments = $documents->sum('total') - $documents->sum('approved');
    $approvalCount = $visualization['approvals']['program'] + $visualization['approvals']['mel'];
    $cards = [
        ['Total kegiatan', $total, $visualization['programs']->count().' program', 'calendar', route('activities', $scope)],
        ['Kegiatan selesai', $counts['done'], 'Dari '.$total.' kegiatan', 'check', route('activities', $scope + ['status' => 'done'])],
        ['Dokumen belum disetujui', $pendingDocuments, 'Dari '.$documents->sum('total').' dokumen wajib', 'file', '#monitoring-documents-title'],
        ['Tahap menunggu persetujuan', $approvalCount, 'Manager Program dan Manager MEL', 'clock', '#monitoring-approvals-title'],
    ];
@endphp
<ul class="portfolio-summary" aria-label="Ringkasan monitoring">
    @foreach($cards as [$label, $value, $caption, $icon, $url])
        @php $hasTarget = $visualization['programs']->isNotEmpty() || !str_starts_with($url, '#'); @endphp
        <li class="portfolio-card">
            <div><span>{{ $label }}</span><x-icon :name="$icon" :size="17" /></div>
            <strong data-kpi>{{ $value }}</strong>
            <small>{{ $caption }}</small>
            @if($hasTarget)<a href="{{ $url }}"><span class="sr-only">{{ $label }}</span><x-icon name="arrow" :size="16" /></a>@endif
        </li>
    @endforeach
</ul>
