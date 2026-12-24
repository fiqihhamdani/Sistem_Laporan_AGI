<x-layout title="Kegiatan">
    <x-cinematic.page-heading title="Kegiatan" description="Jadwal, kelengkapan dokumen, dan status persetujuan." />
    <div class="catalog-layout">
        <aside class="panel catalog-filters" aria-labelledby="activity-search">
            <h2 id="activity-search">Filter kegiatan</h2>
            <form class="activity-filters" method="get">
                @if($reportPeriod)
                    <input type="hidden" name="periode" value="{{ $reportPeriod->format('Y-m') }}">
                @endif
                <label>Cari kegiatan<input name="q" type="search" value="{{ $search }}" placeholder="Cari nama atau kode kegiatan"></label>
                <label>Program<select name="program">
                    <option value="">Semua program</option>
                    @foreach($programs as $program)
                        <option value="{{ $program->id }}" @selected($selectedProgram?->is($program))>{{ $program->name }}</option>
                    @endforeach
                </select></label>
                <label>Status kegiatan<select name="status">
                    <option value="">Semua status</option>
                    @foreach(\App\Models\Activity::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select></label>
                <label>Kelengkapan dokumen<select name="dokumen">
                    <option value="">Semua dokumen</option>
                    <option value="before" @selected($pendingPhase === 'before')>Sebelum · Belum lengkap</option>
                    <option value="after" @selected($pendingPhase === 'after')>Sesudah · Belum lengkap</option>
                </select></label>
                <button class="button secondary" type="submit"><x-icon name="search" :size="16" /> Terapkan</button>
                @if($selectedProgram || $status || $pendingPhase || $reportPeriod || $search !== '')<a class="text-link" href="{{ route('activities') }}">Hapus filter</a>@endif
            </form>
        </aside>
        <section class="catalog-main" aria-labelledby="activity-results">
            <header><h2 id="activity-results">Daftar kegiatan</h2><span class="result-count">{{ $activities->total() }} kegiatan @if($reportPeriod) · {{ $reportPeriod->translatedFormat('F Y') }} @endif</span></header>
            <div class="panel"><x-activity-list :activities="$activities" show-program /></div>
            <x-pager :items="$activities" />
        </section>
    </div>
</x-layout>
