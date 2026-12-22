<x-layout :title="$program->name" section="Program">
    <a class="back-link" href="{{ route('programs') }}">← Semua program</a>
    <div class="page-heading">
        <div><h1>{{ $program->name }}</h1>@if($program->description)<p class="muted">{{ $program->description }}</p>@endif</div>
        <div class="actions">
            @can('assign', \App\Models\Program::class)<a class="button secondary" href="{{ route('program.team', $program) }}">Tentukan Kepala Program</a>@endcan
            @can('manage', \App\Models\Program::class)
                <a class="button secondary" href="{{ route('program.edit', $program) }}">Ubah program</a>
                <a class="button secondary destructive-link" href="{{ route('program.delete', $program) }}">Hapus program</a>
            @endcan
            @can('create', \App\Models\Program::class)
                <a class="button primary" href="{{ route('activity.new', $program) }}"><x-icon name="plus" :size="18" /> Kegiatan baru</a>
            @endcan
        </div>
    </div>
    <div class="meta-bar"><strong>Kepala Program Kerja</strong><span>{{ $program->heads->pluck('name')->join(', ') ?: 'Belum ditunjuk' }}</span></div>
    <section class="section">
        <div class="section-heading"><h2>Kegiatan program</h2><span class="total-label">{{ $activities->count() }} kegiatan</span></div>
        <div class="panel"><x-activity-list :activities="$activities" /></div>
    </section>
</x-layout>
