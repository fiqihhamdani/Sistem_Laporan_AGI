<x-layout :title="$program->name" section="Proyek">
    <x-cinematic.page-heading :title="$program->name" :description="$program->description" :back="route('programs')" back-label="Semua proyek">
            @can('assign', \App\Models\Program::class)<a class="button secondary" href="{{ route('program.team', $program) }}">Tentukan Kepala Program</a>@endcan
            @can('manage', \App\Models\Program::class)
                <a class="button secondary" href="{{ route('program.edit', $program) }}">Ubah proyek</a>
                <a class="button secondary destructive-link" href="{{ route('program.delete', $program) }}">Hapus proyek</a>
            @endcan
            @can('create', \App\Models\Program::class)
                <a class="button primary" href="{{ route('activity.new', $program) }}"><x-icon name="plus" :size="18" /> Kegiatan baru</a>
            @endcan
    </x-cinematic.page-heading>
    <div class="catalog-layout">
        <aside class="form-stack" aria-label="Informasi proyek">
            <section class="panel catalog-filters" aria-labelledby="program-team-title">
                <h2 id="program-team-title">Donor dan tim proyek</h2>
                <dl>
                    <dt>Donor</dt>
                    <dd>
                        @if($program->donor)
                            <a class="text-link" href="{{ route('programs', ['donor' => $program->donor_id]) }}">{{ $program->donor->name }}</a>
                        @else
                            Belum ditetapkan
                        @endif
                    </dd>
                    <dt>Kepala Program Kerja</dt><dd>{{ $program->heads->pluck('name')->join(', ') ?: 'Belum ditunjuk' }}</dd>
                </dl>
            </section>
            <section class="panel catalog-filters" aria-labelledby="project-period-title">
                <h2 id="project-period-title">Periode proyek</h2>
                @if($program->durationDays() !== null)
                    <dl>
                        <div><dt>Tanggal mulai</dt><dd>{{ $program->starts_on->translatedFormat('d F Y') }}</dd></div>
                        <div><dt>Tanggal selesai</dt><dd>{{ $program->ends_on->translatedFormat('d F Y') }}</dd></div>
                        <div><dt>Durasi proyek</dt><dd>{{ $program->durationDays() }} hari kalender</dd></div>
                    </dl>
                @else
                    <p class="muted">Tanggal proyek belum ditetapkan.</p>
                @endif
            </section>
        </aside>
    <section class="catalog-main" aria-labelledby="program-activities-title">
        <div class="section-heading"><h2 id="program-activities-title">Kegiatan proyek</h2><span class="total-label">{{ $activities->count() }} kegiatan</span></div>
        <div class="panel"><x-activity-list :activities="$activities" /></div>
    </section>
    </div>
</x-layout>
