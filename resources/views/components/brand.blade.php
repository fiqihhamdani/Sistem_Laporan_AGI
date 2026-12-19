@props(['linked' => true])
@if($linked)
    <a href="{{ route('dashboard') }}" class="brand">
@else
    <div class="brand">
@endif
    @if(is_file(public_path('brand/akar-logo.svg')))
        <img src="{{ asset('brand/akar-logo.svg') }}" alt="Akar Global Inisiatif">
    @else
        <span class="wordmark">AGI</span>
        <span class="brand-name">Akar Global<br>Inisiatif</span>
    @endif
@if($linked)
        <span class="sr-only">Dasbor</span>
    </a>
@else
    </div>
@endif
