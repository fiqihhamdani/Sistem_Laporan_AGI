@props(['name', 'size' => 20])
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('dashboard') <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/> @break
        @case('folder') <path d="M3 6a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v11H3z"/> @break
        @case('calendar') <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-14 5h3m4 0h3"/> @break
        @case('users') <circle cx="9" cy="8" r="3"/><path d="M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2m2-16a3 3 0 0 1 0 6m1 4a4 4 0 0 1 3 4v2"/> @break
        @case('settings') <path d="M4 7h16M4 12h16M4 17h16"/><rect x="7" y="5" width="4" height="4" rx="1" fill="white"/><rect x="14" y="10" width="4" height="4" rx="1" fill="white"/><rect x="8" y="15" width="4" height="4" rx="1" fill="white"/> @break
        @case('arrow') <path d="M4 12h15m-6-6 6 6-6 6"/> @break
        @case('chevron') <path d="m9 6 6 6-6 6"/> @break
        @case('down') <path d="m6 9 6 6 6-6"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('check') <path d="m4 12 5 5L20 6"/> @break
        @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
        @case('file') <path d="M5 3h9l5 5v13H5zM14 3v6h5M8 13h8m-8 4h6"/> @break
        @case('download') <path d="M12 3v12m-4-4 4 4 4-4M4 16v4h16v-4"/> @break
        @case('exit') <path d="M10 4H4v16h6m-1-8h12m-4-4 4 4-4 4"/> @break
        @case('sidebar') <rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/> @break
        @case('menu') <path d="M4 6h16M4 12h16M4 18h16"/> @break
        @case('search') <circle cx="10" cy="10" r="6"/><path d="m15 15 5 5"/> @break
    @endswitch
</svg>
