<a href="{{ route('dashboard') }}" class="brand" aria-label="Akar Global Inisiatif, dasbor">
    @if(is_file(public_path('brand/akar-logo.svg')))
        <img src="{{ asset('brand/akar-logo.svg') }}" alt="Akar Global Inisiatif">
    @else
        <span class="wordmark" aria-hidden="true">akar<span>.</span></span>
        <span class="brand-name" aria-hidden="true">Akar Global<br>Inisiatif</span>
    @endif
</a>
