@props(['agenda', 'scope'])
@php
    ['month' => $month, 'scheduled' => $scheduled, 'selectedDate' => $selectedDate, 'today' => $today, 'unscheduled' => $unscheduled, 'nextActivity' => $nextActivity] = $agenda;
    $data = [
        'month' => $month->format('Y-m'),
        'selected' => $selectedDate,
        'today' => $today,
        'offset' => $month->dayOfWeekIso - 1,
        'days' => $month->daysInMonth,
        'events' => $scheduled->map(fn ($items) => $items->map(fn ($activity) => [
            'name' => $activity->name,
            'context' => implode(' · ', array_filter([
                $activity->code, $activity->program->name, $activity->scheduleLabel(), $activity->locationLabel(compact: true),
            ], filled(...))),
            'url' => route('activity', $activity),
        ])->values()),
    ];
@endphp
<section class="agenda-panel" id="agenda" data-living-agenda aria-labelledby="agenda-title">
    <header class="flex items-center justify-between gap-2">
        <div><h2 id="agenda-title">Jadwal kegiatan</h2><p>{{ ucfirst($month->translatedFormat('F Y')) }}</p></div>
        <div class="agenda-months flex gap-1">
            <a href="{{ route('dashboard', $scope + ['bulan' => $month->copy()->subMonth()->format('Y-m')]) }}#agenda" aria-label="Bulan sebelumnya"><x-icon name="chevron" :size="16" /></a>
            <a href="{{ route('dashboard', $scope + ['bulan' => $month->copy()->addMonth()->format('Y-m')]) }}#agenda" aria-label="Bulan berikutnya"><x-icon name="chevron" :size="16" /></a>
        </div>
    </header>
    <script type="application/json">{!! \Illuminate\Support\Js::encode($data) !!}</script>
    <div data-calendar></div>
    <ul class="role-list" data-agenda-fallback>
        @forelse($scheduled->flatten(1)->unique('id') as $activity)
            <li><a href="{{ route('activity', $activity) }}"><span>{{ $activity->name }}<small>{{ $activity->code }} · {{ $activity->scheduleLabel() }}@if($location = $activity->locationLabel(compact: true)) · {{ $location }}@endif</small></span><x-icon name="arrow" :size="15" /></a></li>
        @empty
            <li class="muted">Belum ada jadwal pada bulan ini.</li>
        @endforelse
    </ul>
    @if($nextActivity && $nextActivity->scheduled_on->format('Y-m') !== $data['month'])
        <ul class="role-list agenda-upcoming">
            <li><a href="{{ route('activity', $nextActivity) }}"><span>{{ $nextActivity->name }}<small>{{ $nextActivity->code }} · Kegiatan terdekat · {{ $nextActivity->scheduleLabel() }}@if($location = $nextActivity->locationLabel(compact: true)) · {{ $location }}@endif</small></span><x-icon name="arrow" :size="15" /></a></li>
        </ul>
    @endif
    @if($unscheduled->isNotEmpty())
        <details class="agenda-unscheduled" @if($scheduled->isEmpty()) open @endif>
            <summary>Belum dijadwalkan</summary>
            <ul class="role-list">
                @foreach($unscheduled as $activity)
                    <li><a href="{{ route('activity', $activity) }}"><span>{{ $activity->name }}<small>{{ $activity->code }} · {{ $activity->program->name }}</small></span><x-icon name="arrow" :size="15" /></a></li>
                @endforeach
            </ul>
        </details>
    @endif
</section>
