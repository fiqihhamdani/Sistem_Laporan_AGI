<header class="atlas-masthead">
    <div class="atlas-nav-inner">
        <a class="atlas-brand" href="{{ route('dashboard') }}" aria-label="Living Atlas, dasbor">
            @if(is_file(public_path('brand/akar-logo.svg')))
                <img src="{{ asset('brand/akar-logo.svg') }}" width="42" height="42" alt="">
            @else
                <span aria-hidden="true">AGI</span>
            @endif
            <span><strong>Living Atlas</strong><small>Akar Global Inisiatif</small></span>
        </a>
        <nav class="atlas-nav" aria-label="Navigasi utama">
            <a href="{{ route('dashboard') }}" aria-current="page">Dasbor</a>
            <a href="{{ route('programs') }}">Program</a>
            <a href="{{ route('activities') }}">Kegiatan</a>
        </nav>
        <details class="atlas-account">
            <summary>
                <span class="atlas-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="atlas-account-name"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role->label() }}</small></span>
                <span class="sr-only">Menu akun</span><x-icon name="down" :size="15" />
            </summary>
            <div class="atlas-account-menu">
                <a href="{{ route('account') }}">Akun saya</a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Keluar <x-icon name="exit" :size="17" /></button>
                </form>
            </div>
        </details>
    </div>
</header>
