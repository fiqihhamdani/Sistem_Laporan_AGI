@props(['title', 'section' => $title])
<!doctype html>
<html lang="id" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <title>{{ $title }} · Akar Global Inisiatif</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip" href="#konten">Lewati ke konten</a>
    <div class="shell">
        <aside class="sidebar" id="navigasi">
            <x-brand />
            <p class="nav-label">Ruang kerja</p>
            <nav aria-label="Navigasi utama">
                @foreach([
                    ['dashboard', 'dashboard', 'Dasbor', request()->routeIs('dashboard')],
                    ['programs', 'folder', 'Program', request()->routeIs('programs', 'program', 'program.*')],
                    ['activities', 'calendar', 'Kegiatan', request()->routeIs('activities', 'activity', 'activity.*')],
                ] as [$route, $icon, $label, $selected])
                    <a href="{{ route($route) }}" @class(['nav-link', 'selected' => $selected]) @if($selected) aria-current="page" @endif>
                        <x-icon :name="$icon" /> {{ $label }}
                    </a>
                @endforeach
                @if(auth()->user()->role === \App\Enums\Role::Mel)
                    <p class="nav-label administration">Administrasi</p>
                    <a href="{{ route('users') }}" @class(['nav-link', 'selected' => request()->routeIs('users', 'user.*')])><x-icon name="users" /> Pengguna</a>
                    <a href="{{ route('settings') }}" @class(['nav-link', 'selected' => request()->routeIs('settings*')])><x-icon name="settings" /> Pengaturan</a>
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
                    <span>Ruang kerja</span><x-icon name="chevron" :size="13" /><strong>{{ $section }}</strong>
                </div>
                <span class="today"><x-icon name="calendar" :size="17" /> {{ now()->translatedFormat('d F Y') }}</span>
            </header>
            <main id="konten" class="content">
                <x-messages />
                {{ $slot }}
            </main>
            <footer class="footer"><span>Akar Global Inisiatif</span><span>Sistem Pelaporan &amp; Monitoring</span></footer>
        </div>
    </div>
</body>
</html>
