@props(['title', 'section' => $title, 'atlas' => false])
<!doctype html>
<html lang="id" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <meta name="description" content="Pelaporan kegiatan dan pemantauan program Akar Global Inisiatif.">
    <title>{{ $title }} · Akar Global Inisiatif</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <noscript><style>@media(max-width:850px){.shell .sidebar{position:static;display:flex;width:100%;height:auto}.menu-button{display:none!important}}</style></noscript>
</head>
<body @class(['atlas-shell' => $atlas])>
    <a class="skip" href="#konten">Lewati ke konten</a>
    @if($atlas)
        <x-living.atlas-navigation />
        <main id="konten" class="content atlas-content" tabindex="-1">
            <x-messages />
            {{ $slot }}
        </main>
    @else
    <div class="shell">
        <aside class="sidebar" id="navigasi">
            <div class="sidebar-brand"><x-brand /></div>
            <nav aria-label="Navigasi utama">
                <p class="nav-label">Ruang kerja</p>
                @foreach([
                    ['dashboard', 'dashboard', 'Dasbor', request()->routeIs('dashboard')],
                    ['programs', 'folder', 'Program', request()->routeIs('programs', 'program', 'program.*')],
                    ['activities', 'calendar', 'Kegiatan', request()->routeIs('activities', 'activity', 'activity.*')],
                ] as [$route, $icon, $label, $selected])
                    <a href="{{ route($route) }}" @class(['nav-link', 'selected' => $selected]) title="{{ $label }}" @if($selected) aria-current="page" @endif>
                        <x-icon :name="$icon" /> <span>{{ $label }}</span>
                    </a>
                @endforeach
                @if(auth()->user()->role === \App\Enums\Role::Mel)
                    <div class="nav-group">
                        <p class="nav-label">Administrasi</p>
                        <a href="{{ route('users') }}" title="Pengguna" @class(['nav-link', 'selected' => request()->routeIs('users', 'user.*')]) @if(request()->routeIs('users', 'user.*')) aria-current="page" @endif><x-icon name="users" /> <span>Pengguna</span></a>
                        <a href="{{ route('settings') }}" title="Pengaturan" @class(['nav-link', 'selected' => request()->routeIs('settings*')]) @if(request()->routeIs('settings*')) aria-current="page" @endif><x-icon name="settings" /> <span>Pengaturan</span></a>
                    </div>
                @endif
            </nav>
            <div class="sidebar-foot">
                <a href="{{ route('account') }}" class="identity">
                    <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role->label() }}</small></span>
                </a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="exit" title="Keluar" aria-label="Keluar"><x-icon name="exit" :size="19" /></button>
                </form>
            </div>
        </aside>
        <div class="workspace">
            <header class="topbar">
                <div class="top-path">
                    <button class="menu-button" type="button" aria-expanded="false" aria-controls="navigasi" data-menu aria-label="Buka navigasi"><x-icon name="menu" /></button>
                    <button class="sidebar-toggle" type="button" aria-expanded="true" aria-controls="navigasi" data-sidebar-toggle
                        aria-label="Ciutkan navigasi" title="Ciutkan navigasi" hidden><x-icon name="sidebar" :size="17" /></button>
                    <span>Ruang kerja</span><x-icon name="chevron" :size="13" /><strong>{{ $section }}</strong>
                </div>
                <span class="today"><x-icon name="calendar" :size="17" /> {{ now()->translatedFormat('d F Y') }}</span>
            </header>
            <button class="nav-backdrop" type="button" tabindex="-1" aria-label="Tutup menu" data-close-menu hidden></button>
            <main id="konten" class="content" tabindex="-1">
                <x-messages />
                {{ $slot }}
            </main>
            <footer class="footer">Akar Global Inisiatif</footer>
        </div>
    </div>
    @endif
</body>
</html>
