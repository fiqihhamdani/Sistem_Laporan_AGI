@props(['title', 'description' => null, 'back' => null, 'backLabel' => null])
<header {{ $attributes->class(['page-heading', 'reporting-heading']) }}>
    <div>
        @if($back)<a class="back-link" href="{{ $back }}">← {{ $backLabel }}</a>@endif
        <h1>{{ $title }}</h1>
        @if($description)<p class="muted">{{ $description }}</p>@endif
    </div>
    @if(trim((string) $slot) !== '')<div class="actions">{{ $slot }}</div>@endif
</header>
