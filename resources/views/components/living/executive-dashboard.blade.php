@props(['executive', 'counts', 'queue', 'queueOptions', 'queueCounts', 'queueFilter', 'programs', 'programOptions', 'selectedProgram', 'reportPeriod', 'scope', 'visualization', 'urgencyCounts', 'urgency', 'followUps'])
@php
    $statuses = \App\Models\Activity::STATUSES;
    $periodValue = $reportPeriod?->format('Y-m');
    $periodQuery = $periodValue ? ['periode' => $periodValue] : [];
    $queueScope = $scope + $periodQuery;
    $comparison = $executive['comparison'];
    $scale = max(1, max(array_column($comparison, 'total') ?: [0]));
@endphp

<div class="atlas-dashboard" data-role="director">
    <x-living.executive-overview :$executive :$visualization :$queueCounts :$queueScope :$selectedProgram
        :programCount="$programs->count()" :activityCount="array_sum($counts)" />
    <x-living.executive-flow :$statuses :$counts :$programs :$scope />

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
