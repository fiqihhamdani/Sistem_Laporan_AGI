@props(['role', 'heading', 'scopeLabel', 'value', 'metric', 'rows', 'summaryTitle', 'ratio' => null])
<header class="reporting-overview" aria-labelledby="workspace-title">
    <div class="overview-work">
        <p class="overview-role">{{ $role }} <time datetime="{{ now()->toDateString() }}">{{ now()->translatedFormat('d F Y') }}</time></p>
        <h1 id="workspace-title">{{ $heading }}</h1>
        <p class="overview-scope">{{ $scopeLabel }}</p>
        <div class="overview-kpi" role="group" aria-label="{{ $value }} {{ $metric }}" data-kpi><strong>{{ $value }}</strong><span>{{ $metric }}</span></div>
        @if(trim((string) $slot) !== '')<div class="actions overview-actions">{{ $slot }}</div>@endif
    </div>
    <section class="overview-summary" aria-labelledby="overview-summary-title">
        <h2 id="overview-summary-title">{{ $summaryTitle }}</h2>
        <dl>
            @foreach($rows as [$label, $count])
                <div><dt>{{ $label }}</dt><dd>{{ $count }}</dd></div>
            @endforeach
        </dl>
        @if($ratio)
            <div class="overview-completion">
                <p><span>{{ $ratio['label'] }}</span><strong>{{ round(100 * $ratio['value'] / $ratio['max']) }}%</strong></p>
                <progress value="{{ $ratio['value'] }}" max="{{ $ratio['max'] }}" aria-label="{{ $ratio['label'] }}"></progress>
                <small>{{ $ratio['value'] }} dari {{ $ratio['max'] }} {{ $ratio['unit'] }}</small>
            </div>
        @endif
    </section>
</header>
