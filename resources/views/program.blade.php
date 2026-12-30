<x-layout :title="$program->name" section="Proyek">
    <x-cinematic.page-heading class="project-heading" :title="$program->name" :description="$program->description" :back="route('programs')" back-label="Semua proyek">
        @can('assign', \App\Models\Program::class)
            <a class="button secondary" href="{{ route('program.team', $program) }}">Tentukan Koord</a>
        @endcan
        @can('manage', \App\Models\Program::class)
            <a class="button secondary" href="{{ route('program.edit', $program) }}">Ubah proyek</a>
            <a class="button secondary destructive-link" href="{{ route('program.delete', $program) }}">Hapus proyek</a>
        @endcan
        @can('create', \App\Models\Program::class)
            <a class="button primary" href="{{ route('activity.new', $program) }}"><x-icon name="plus" :size="18" /> Kegiatan baru</a>
        @endcan
    </x-cinematic.page-heading>
    @can('assign', \App\Models\Program::class)
        <p class="matrix-action"><a class="button secondary" href="{{ route('program.matrix', $program) }}">Atur matriks proyek</a></p>
    @endcan
    <div class="catalog-layout">
        <aside class="form-stack" aria-label="Informasi proyek">
            <section class="panel catalog-filters" aria-labelledby="program-funding-title">
                <h2 id="program-funding-title">Pendanaan</h2>
                @if($program->donor)
                    <dl>
                        <div>
                            <dt>Donor utama</dt>
                            <dd>
                                <a class="text-link" href="{{ route('programs', ['donor' => $program->donor_id]) }}">{{ $program->donor->name }}</a>
                                <x-project-matrix.funding-period :funding="$program->fundings->firstWhere('donor_id', $program->donor_id)" />
                            </dd>
                        </div>
                        @foreach($program->fundings->where('donor_id', '!=', $program->donor_id) as $funding)
                            <div>
                                <dt>Donor tambahan</dt>
                                <dd>
                                    <a class="text-link" href="{{ route('programs', ['donor' => $funding->donor_id]) }}">{{ $funding->donor->name }}</a>
                                    <x-project-matrix.funding-period :funding="$funding" />
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="muted">Belum ditetapkan.</p>
                @endif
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
            <section class="panel catalog-filters" aria-labelledby="project-locations-title">
                <h2 id="project-locations-title">Lokasi proyek</h2>
                <ul class="matrix-list">
                    @forelse($program->locations as $location)
                        <li>
                            {{ collect([$location->village, $location->district, $location->regency])->filter(fn ($value) => filled($value))->join(', ') }}
                            @if($location->details)<span class="matrix-note">{{ $location->details }}</span>@endif
                        </li>
                    @empty
                        <li class="muted">Lokasi belum dicatat.</li>
                    @endforelse
                </ul>
            </section>
            <section class="panel catalog-filters" aria-labelledby="program-team-title">
                <h2 id="program-team-title">Tim proyek</h2>
                <dl>
                    <div>
                        <dt>Koord (Kepala Program)</dt>
                        <dd>
                            <ul class="matrix-list">
                                @forelse($program->heads as $head)
                                    <li>
                                        {{ $head->name }}
                                        @if($head->pivot->coordination_note)<span class="matrix-note">{{ $head->pivot->coordination_note }}</span>@endif
                                    </li>
                                @empty
                                    <li class="muted">Belum ditunjuk</li>
                                @endforelse
                            </ul>
                        </dd>
                    </div>
                    @php $pics = $program->pics->groupBy('role'); @endphp
                    @foreach(\App\Models\ProgramPic::ROLES as $role => $label)
                        <div>
                            <dt>{{ $label }}</dt>
                            <dd>
                                <ul class="matrix-list">
                                    @forelse($pics->get($role, []) as $pic)
                                        <li>
                                            {{ $pic->user->name }}@unless($pic->user->active) <small class="muted">(nonaktif)</small>@endunless
                                            @if($pic->note)<span class="matrix-note">{{ $pic->note }}</span>@endif
                                        </li>
                                    @empty
                                        <li class="muted">Belum ditunjuk</li>
                                    @endforelse
                                </ul>
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        </aside>
    <section class="catalog-main" aria-labelledby="program-activities-title">
        <div class="section-heading"><h2 id="program-activities-title">Kegiatan proyek</h2><span class="total-label">{{ $activities->count() }} kegiatan</span></div>
        <div class="panel"><x-activity-list :activities="$activities" /></div>
    </section>
    </div>
</x-layout>
