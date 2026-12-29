@props(['section'])
@php
    $user = auth()->user();
    $links = [
        ['dashboard', 'Dasbor', $section === 'Dasbor'],
        ['donors', 'Donor', $section === 'Donor'],
        ['programs', 'Proyek', $section === 'Proyek' || request()->routeIs('program.*', 'legacy.program.*')],
        ['activities', 'Kegiatan', $section === 'Kegiatan' || request()->routeIs('activity.*')],
    ];
    if ($user->role === \App\Enums\Role::Mel) {
        $links[] = ['users', 'Pengguna', $section === 'Pengguna'];
        $links[] = ['settings', 'Pengaturan', $section === 'Pengaturan'];
    }
@endphp
<header class="reporting-bar">
    <x-brand />
    <nav aria-label="Navigasi utama" class="reporting-nav">
        @foreach($links as [$route, $label, $current])
            <a href="{{ route($route) }}" @if($current) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <details class="reporting-account" data-account-menu>
        <summary>
            <span class="account-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <span class="account-label"><strong>{{ $user->name }}</strong><small>{{ $user->role->label() }}</small></span>
            <span class="sr-only">Menu akun</span><x-icon name="down" :size="16" />
        </summary>
        <div class="account-menu">
            <a href="{{ route('account') }}" @if(request()->routeIs('account')) aria-current="page" @endif>Akun saya</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Keluar <x-icon name="exit" :size="17" /></button></form>
        </div>
    </details>
</header>
