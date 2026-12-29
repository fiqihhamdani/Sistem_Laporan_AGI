@props(['funding'])

@if($funding?->starts_on && $funding?->ends_on)
    <span class="matrix-note">{{ $funding->starts_on->translatedFormat('d F Y') }} – {{ $funding->ends_on->translatedFormat('d F Y') }}</span>
@else
    <span class="matrix-note">Periode belum dicatat</span>
@endif
