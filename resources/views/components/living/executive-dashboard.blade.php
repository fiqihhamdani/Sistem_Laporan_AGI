@props(['executive', 'counts', 'queue', 'queueOptions', 'queueCounts', 'queueFilter', 'programs', 'programOptions', 'selectedProgram', 'reportPeriod', 'scope', 'visualization', 'urgencyCounts', 'urgency', 'followUps'])
@php
    $statuses = \App\Models\Activity::STATUSES;
    $documentTotal = array_sum(array_column($visualization['documents'], 'total'));
    $documentApproved = array_sum(array_column($visualization['documents'], 'approved'));
    $approvals = $visualization['approvals'];
    $pending = $approvals['program'] + $approvals['mel'] + $approvals['director'];
    $periodValue = $reportPeriod?->format('Y-m');
    $periodQuery = $periodValue ? ['periode' => $periodValue] : [];
    $queueScope = $scope + $periodQuery;
    $queueUrl = fn (string $filter) => route('dashboard', $queueScope + ['antrean' => $filter]).'#tindak-lanjut';
    $summary = [
        ['Laporan diajukan', $executive['reportCount'], 'Kegiatan dengan pengajuan tahap Sesudah', null],
        ['Kelengkapan dokumen', $documentTotal ? round(100 * $documentApproved / $documentTotal).'%' : '—', $documentApproved.' dari '.$documentTotal.' dokumen disetujui', null],
        ['Tahap menunggu keputusan', $pending, 'Manager Program, MEL, atau Direktur', route('dashboard', $queueScope).'#tindak-lanjut'],
        ['Dokumen perlu revisi', $executive['revisionCount'], 'Pada tahap kegiatan yang terbuka', $queueUrl('revision')],
    ];
    $landscape = is_file(public_path('brand/dokumentasi-akar.jpg')) ? 'brand/dokumentasi-akar.jpg' : 'brand/lanskap-agi.webp';
    $comparison = $executive['comparison'];
    $scale = max(1, max(array_column($comparison, 'total') ?: [0]));
@endphp

<div class="atlas-dashboard" data-role="director">
    <section class="atlas-overview" aria-labelledby="atlas-title">
        <img class="atlas-landscape" src="{{ asset($landscape) }}" width="1440" height="960" alt="" fetchpriority="high">
        <div class="atlas-overview-copy">
            <span class="atlas-role">{{ auth()->user()->role->label() }}</span>
            <h1 id="atlas-title">Dasbor pelaporan</h1>
            <p>{{ $selectedProgram?->name ?? $programs->count().' program' }} <span aria-hidden="true">/</span> {{ array_sum($counts) }} kegiatan</p>
            <a class="atlas-overview-link" href="#alur-pelaporan">Lihat alur pelaporan <x-icon name="down" :size="17" /></a>
        </div>
        <time class="atlas-date" datetime="{{ now()->toDateString() }}"><x-icon name="calendar" :size="16" /> {{ now()->translatedFormat('d F Y') }}</time>
        <aside class="atlas-priority" aria-labelledby="atlas-priority-title">
            <h2 id="atlas-priority-title">Pengesahan Direktur</h2>
            <div class="atlas-priority-count"><strong>{{ $approvals['director'] }}</strong><span>tahap menunggu<br>pengesahan Anda</span></div>
            <a href="{{ $approvals['director'] ? $queueUrl('director') : route('dashboard', $queueScope).'#tindak-lanjut' }}">{{ $approvals['director'] ? 'Tinjau pengesahan' : 'Buka antrean' }} <x-icon name="arrow" :size="16" /></a>
        </aside>
    </section>

    <section class="atlas-summary" aria-labelledby="atlas-summary-title">
        <h2 id="atlas-summary-title" class="sr-only">Ringkasan laporan</h2>
        <dl>
            @foreach($summary as [$label, $value, $description, $url])
                <div class="atlas-measure">
                    <dt>
                        {{ $label }}
                        @if($url)
                            <a href="{{ $url }}" aria-label="Lihat {{ mb_strtolower($label) }}"><x-icon name="arrow" :size="16" /></a>
                        @endif
                    </dt>
                    <dd><strong>{{ $value }}</strong><small>{{ $description }}</small></dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="atlas-pipeline" id="alur-pelaporan" aria-labelledby="atlas-pipeline-title">
        <header class="atlas-section-head">
            <div><h2 id="atlas-pipeline-title">Alur pelaporan</h2><p>Pilih status untuk membuka daftar kegiatan.</p></div>
            <a class="atlas-text-link" href="{{ route('activities', $scope) }}">Semua kegiatan <x-icon name="arrow" :size="16" /></a>
        </header>
        <ol class="atlas-states">
            @foreach($statuses as $status => $label)
                <li class="atlas-state atlas-state-{{ $status }}">
                    <a href="{{ route('activities', $scope + ['status' => $status]) }}">
                        <i aria-hidden="true"></i><span>{{ $label }}</span><strong>{{ $counts[$status] }}</strong>
                    </a>
                </li>
            @endforeach
        </ol>
    </section>

    <div class="atlas-workbench">
        <x-living.queue :$queue queue-title="Perlu ditindaklanjuti" :$queueOptions :$queueCounts :$queueFilter :scope="$queueScope" />
        <section class="atlas-recent" aria-labelledby="atlas-recent-title">
            <header class="atlas-section-head"><h2 id="atlas-recent-title">Aktivitas terbaru</h2><x-icon name="clock" :size="19" /></header>
            <ol class="atlas-events">
                @forelse($executive['recent'] as $event)
                    <li>
                        <span class="atlas-event-icon"><x-icon :name="$event['icon']" :size="16" /></span>
                        <div>
                            <a href="{{ $event['url'] }}"><strong>{{ $event['label'] }}</strong><span>{{ $event['subject'] ?? $event['activity'] }}</span></a>
                            @if($event['subject'])<small>{{ $event['activity'] }}</small>@endif
                            <small>
                                @if($event['actor']){{ $event['actor'] }} <span aria-hidden="true">/</span>@endif
                                <time datetime="{{ $event['date']->toIso8601String() }}">{{ $event['date']->translatedFormat('d M, H:i') }}</time>
                            </small>
                        </div>
                    </li>
                @empty
                    <li class="empty">Belum ada pembaruan pada cakupan ini.</li>
                @endforelse
            </ol>
        </section>
    </div>

    <section class="atlas-comparison" id="progres-program" aria-labelledby="atlas-comparison-title">
        <header class="atlas-section-head">
            <div>
                <h2 id="atlas-comparison-title">Progres program</h2>
                <p>{{ $reportPeriod ? 'Jadwal mulai pada '.$reportPeriod->translatedFormat('F Y') : 'Status kegiatan pada program yang dipilih' }}</p>
            </div>
            <form class="atlas-filters" method="get" action="{{ route('dashboard') }}#progres-program">
                <label>Program
                    <select name="program">
                        <option value="">Semua program</option>
                        @foreach($programOptions as $option)
                            <option value="{{ $option->id }}" @selected($selectedProgram?->is($option))>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Bulan jadwal <input type="month" name="periode" value="{{ $periodValue }}"></label>
                <button class="atlas-button" type="submit">Terapkan</button>
                @if($selectedProgram || $reportPeriod)<a class="atlas-text-link" href="{{ route('dashboard') }}#progres-program">Hapus filter</a>@endif
            </form>
        </header>
        @if($comparison === [])
            <p class="empty">Belum ada program yang dapat ditampilkan.</p>
        @else
            <ul class="atlas-legend" aria-label="Legenda status">
                @foreach($statuses as $status => $label)
                    <li class="atlas-state-{{ $status }}"><i aria-hidden="true"></i>{{ $label }}</li>
                @endforeach
            </ul>
            <ol class="atlas-bars">
                @foreach($comparison as ['program' => $program, 'statuses' => $values, 'total' => $total])
                    <li>
                        <div><a href="{{ route('program', $program) }}" class="atlas-text-link">{{ $program->name }}</a><small>{{ $total }} kegiatan</small></div>
                        @if($total)
                            <div class="atlas-bar" style="--atlas-series: {{ $scale }}">
                                @foreach($values as $status => $value)
                                    @if($value)
                                        <a class="atlas-state-{{ $status }}" style="--atlas-n: {{ $value }}"
                                            href="{{ route('activities', ['program' => $program->id, 'status' => $status] + $periodQuery) }}"
                                            aria-label="{{ $program->name }}, {{ $value }} kegiatan {{ $statuses[$status] }}"
                                            title="{{ $value }} kegiatan {{ $statuses[$status] }}">{{ $value }}</a>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <p>Belum ada kegiatan pada cakupan ini.</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    <x-living.urgency :counts="$urgencyCounts" :selected="$urgency" :items="$followUps" :$scope />
    <details class="atlas-disclosure">
        <summary>Rincian dokumen dan persetujuan <x-icon name="down" :size="18" /></summary>
        <x-monitoring-charts :$visualization :programs="$programOptions" :show-program-filter="false" />
    </details>
    <x-living.program-ledger :$programs />
    <x-living.tree :$programs />
</div>
