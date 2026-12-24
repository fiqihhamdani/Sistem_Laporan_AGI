<x-layout title="Kegiatan">
    <div class="page-heading"><div><h1>Kegiatan</h1><p class="muted">Jadwal, kelengkapan dokumen, dan status persetujuan.</p></div></div>
    <div class="list-toolbar">
        <form class="activity-filters" method="get">
            @if($reportPeriod)
                <input type="hidden" name="periode" value="{{ $reportPeriod->format('Y-m') }}">
            @endif
            <label><span class="sr-only">Cari kegiatan</span><input name="q" type="search" value="{{ $search }}" placeholder="Cari nama atau kode kegiatan"></label>
            <label><span class="sr-only">Program</span><select name="program">
                <option value="">Semua program</option>
                @foreach($programs as $program)
                    <option value="{{ $program->id }}" @selected($selectedProgram?->is($program))>{{ $program->name }}</option>
                @endforeach
            </select></label>
            <label><span class="sr-only">Status kegiatan</span><select name="status">
                <option value="">Semua status</option>
                @foreach(\App\Models\Activity::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label><span class="sr-only">Kelengkapan dokumen</span><select name="dokumen">
                <option value="">Semua dokumen</option>
                <option value="before" @selected($pendingPhase === 'before')>Sebelum · Belum lengkap</option>
                <option value="after" @selected($pendingPhase === 'after')>Sesudah · Belum lengkap</option>
            </select></label>
            <button class="button secondary" type="submit"><x-icon name="search" :size="16" /> Terapkan</button>
            @if($selectedProgram || $status || $pendingPhase || $reportPeriod || $search !== '')<a class="text-link" href="{{ route('activities') }}">Hapus filter</a>@endif
        </form>
        <span class="result-count">{{ $activities->total() }} kegiatan @if($reportPeriod) · {{ $reportPeriod->translatedFormat('F Y') }} @endif</span>
    </div>
    <div class="panel"><x-activity-list :activities="$activities" show-program /></div>
    <x-pager :items="$activities" />
</x-layout>
