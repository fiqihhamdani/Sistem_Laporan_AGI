<x-layout title="Dasbor">
    @php
        $heading = match ($role) {
            \App\Enums\Role::Director => 'Gambaran program',
            \App\Enums\Role::Program => 'Pengelolaan program',
            \App\Enums\Role::Mel => 'Evaluasi dan tindak lanjut',
            \App\Enums\Role::Finance => 'Verifikasi keuangan',
            \App\Enums\Role::Lead => 'Program kerja saya',
            \App\Enums\Role::Field => 'Agenda lapangan',
        };
        $queueTitle = match ($role) {
            \App\Enums\Role::Program => 'Antrean persetujuan',
            \App\Enums\Role::Mel => 'Perlu dievaluasi',
            \App\Enums\Role::Lead, \App\Enums\Role::Field => 'Dokumen dan revisi tim',
            default => 'Perlu ditindaklanjuti',
        };
        $activityProgram = $selectedProgram ?? ($programOptions->count() === 1 ? $programOptions->first() : null);
        $scope = $selectedProgram ? ['program' => $selectedProgram->id] : [];
    @endphp
    <div class="living-dashboard" data-role="{{ $role->value }}">
        <header class="living-hero">
            <svg class="topography" viewBox="0 0 480 150" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
                <g fill="none" stroke="currentColor">
                    @for($line = 0; $line < 9; $line++)
                        <path transform="translate({{ $line * 10 }} {{ $line * 6 }})" d="M130 183C117 106 223 138 237 77S278 26 331 46 366 68 417 32 487 37 485-20" />
                    @endfor
                </g>
            </svg>
            <div>
                <p class="eyebrow">{{ $role->label() }}</p>
                <h1>{{ $heading }}</h1>
                <p class="hero-scope">{{ $selectedProgram ? 'Program '.$selectedProgram->code.' · '.$selectedProgram->name : $programs->count().' program · '.array_sum($counts).' kegiatan' }}</p>
            </div>
            @if($role === \App\Enums\Role::Program)
                <a class="hero-link" href="{{ $activityProgram ? route('activity.new', $activityProgram) : route('program.new') }}">
                    <x-icon name="plus" :size="16" />{{ $activityProgram ? 'Tambah kegiatan' : 'Tambah program' }}
                </a>
            @elseif($role === \App\Enums\Role::Mel)
                <a class="hero-link" href="{{ route('users') }}"><x-icon name="users" :size="16" /> Kelola pengguna</a>
            @endif
        </header>

        @if($role === \App\Enums\Role::Finance)
            <x-living.finance :queue="$financeQueue" :counts="$financeCounts" :state="$financeState" :$scope />
        @else
            <dl class="metrics living-metrics" aria-label="Ringkasan kegiatan">
                @foreach(\App\Models\Activity::STATUSES as $key => $label)
                    <div class="metric"><dt><i class="signal signal-{{ $key }}" aria-hidden="true"></i>{{ $label }}</dt>
                        <dd><a href="{{ route('activities', $scope + ['status' => $key]) }}" aria-label="{{ $counts[$key] }} kegiatan {{ $label }}" data-kpi>{{ $counts[$key] }}</a></dd>
                    </div>
                @endforeach
            </dl>
            <div @class(['role-bento', 'agenda-first' => $role === \App\Enums\Role::Field])>
                @if($agenda && $role === \App\Enums\Role::Field)
                    <x-living.agenda :$agenda :$scope />
                @endif
                <x-living.queue :$queue :$queueTitle />
                @if($agenda && $role !== \App\Enums\Role::Field)
                    <x-living.agenda :$agenda :$scope />
                @elseif($role === \App\Enums\Role::Mel)
                    <x-living.urgency :counts="$urgencyCounts" :selected="$urgency" :items="$followUps" :$scope />
                @elseif($role === \App\Enums\Role::Director)
                    <aside class="monitoring-callout" aria-labelledby="portfolio-title">
                        <h2 id="portfolio-title">Kegiatan selesai</h2>
                        <p><strong data-kpi>{{ $counts['done'] }}</strong> dari {{ array_sum($counts) }} kegiatan</p>
                        <span>Persetujuan akhir sesudah kegiatan telah selesai.</span>
                        <a href="#visualisasi">Lihat visualisasi progres <x-icon name="arrow" :size="16" /></a>
                    </aside>
                @endif
            </div>
        @endif

        @if($visualization !== null)
            <x-monitoring-charts :$visualization :programs="$programOptions" />
        @endif
        @if($tracksUrgency && $role !== \App\Enums\Role::Mel)
            <div class="section"><x-living.urgency :counts="$urgencyCounts" :selected="$urgency" :items="$followUps" :$scope /></div>
        @endif
        @if($visualization !== null)<x-living.tree :$programs />@endif

        <section class="section">
            <div class="section-heading"><h2>Progres per program</h2><a class="text-link" href="{{ route('programs') }}">Daftar program <x-icon name="arrow" :size="16" /></a></div>
            <div class="program-ledger">
            @forelse($programs as $program)
                <details class="program-panel" @if($loop->first) open @endif>
                    <summary>
                        <span class="program-summary"><span class="code">Program {{ $program->code }}</span><strong>{{ $program->name }}</strong></span>
                        <span class="summary-meta">{{ $program->activities->count() }} kegiatan <x-icon name="down" :size="17" /></span>
                    </summary>
                    <div class="details-body">
                        <div class="program-counts">
                            @foreach(\App\Models\Activity::STATUSES as $key => $label)
                                <span><strong>{{ $program->statusCounts[$key] }}</strong> {{ $label }}</span>
                            @endforeach
                        </div>
                        <x-activity-list :activities="$program->activities" />
                        <a class="text-link program-more" href="{{ route('program', $program) }}">Buka program <x-icon name="arrow" :size="16" /></a>
                    </div>
                </details>
            @empty
                <p class="panel empty">Belum ada program yang dapat Anda akses.</p>
            @endforelse
            </div>
        </section>
    </div>
</x-layout>
