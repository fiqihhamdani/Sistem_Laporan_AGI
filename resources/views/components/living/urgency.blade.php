@props(['counts', 'selected', 'items', 'scope'])
@php
    $levels = array_reverse(\App\Enums\Urgency::cases());
    $labels = array_map(fn ($level) => $level->label(), $levels);
    $colors = ['#961f31', '#9e5237', '#8f6a3c', '#60896a'];
    $chart = [
        'labels' => $labels,
        'stacked' => false,
        'series' => [[
            'label' => 'Dokumen RTL',
            'entries' => array_map(fn ($level, $index) => [
                'count' => $counts[$level->value],
                'color' => $colors[$index],
                'url' => route('dashboard', $scope + ['urgensi' => $level->value]).'#urgensi-rtl',
            ], $levels, array_keys($levels)),
        ]],
    ];
@endphp
<section class="urgency-panel" id="urgensi-rtl" aria-labelledby="urgency-title">
    <h2 id="urgency-title">Urgensi RTL</h2>
    <p class="muted">Tingkat urgensi versi terakhir tiap dokumen Rencana Tindak Lanjut.</p>
    @if(array_sum($counts))
        <div data-monitor-chart hidden aria-hidden="true">
            <script type="application/json">{!! \Illuminate\Support\Js::encode($chart) !!}</script>
            <div data-chart-surface></div>
        </div>
    @endif
    <nav class="urgency-filters flex flex-wrap gap-1" aria-label="Filter urgensi">
        <a href="{{ route('dashboard', $scope) }}#urgensi-rtl" @if(!$selected) aria-current="true" @endif>Semua {{ array_sum($counts) }}</a>
        @foreach($levels as $level)
            <a href="{{ route('dashboard', $scope + ['urgensi' => $level->value]) }}#urgensi-rtl" @if($selected === $level) aria-current="true" @endif>{{ $level->label() }} {{ $counts[$level->value] }}</a>
        @endforeach
    </nav>
    <ul class="role-list">
        @forelse($items as [$activity, $stage, $document, $level])
            <li><a href="{{ route('activity', ['activity' => $activity, 'tahap' => $stage->phase]) }}#dokumen-{{ $document->id }}">
                <span>{{ $activity->name }}<small>{{ $level->label() }}</small></span><x-icon name="arrow" :size="16" />
            </a></li>
        @empty
            <li class="muted">Belum ada dokumen RTL pada cakupan ini.</li>
        @endforelse
    </ul>
    <x-pager :items="$items" />
</section>
