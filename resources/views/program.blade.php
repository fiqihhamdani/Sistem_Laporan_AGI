<x-layout :title="$program->name" section="Program">
    <x-cinematic.page-heading :title="$program->name" :description="$program->description" :back="route('programs')" back-label="Semua program">
            @can('assign', \App\Models\Program::class)<a class="button secondary" href="{{ route('program.team', $program) }}">Tentukan Kepala Program</a>@endcan
            @can('manage', \App\Models\Program::class)
                <a class="button secondary" href="{{ route('program.edit', $program) }}">Ubah program</a>
                <a class="button secondary destructive-link" href="{{ route('program.delete', $program) }}">Hapus program</a>
            @endcan
            @can('create', \App\Models\Program::class)
                <a class="button primary" href="{{ route('activity.new', $program) }}"><x-icon name="plus" :size="18" /> Kegiatan baru</a>
            @endcan
    </x-cinematic.page-heading>
    <div class="catalog-layout">
        <aside class="panel catalog-filters" aria-labelledby="program-team-title">
            <h2 id="program-team-title">Tim program</h2>
            <dl><dt>Kepala Program Kerja</dt><dd>{{ $program->heads->pluck('name')->join(', ') ?: 'Belum ditunjuk' }}</dd></dl>
        </aside>
    <section class="catalog-main" aria-labelledby="program-activities-title">
        <div class="section-heading"><h2 id="program-activities-title">Kegiatan program</h2><span class="total-label">{{ $activities->count() }} kegiatan</span></div>
        <div class="panel"><x-activity-list :activities="$activities" /></div>
    </section>
    </div>
</x-layout>
