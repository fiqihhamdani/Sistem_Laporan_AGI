<x-layout title="Program">
    <div class="page-heading">
        <div><h1>Program</h1><p class="muted">Program dan tim yang dapat Anda akses.</p></div>
        @can('manage', \App\Models\Program::class)<a href="{{ route('program.new') }}" class="button primary"><x-icon name="plus" :size="18" /> Program baru</a>@endcan
    </div>
    <div class="list-toolbar">
        <form class="search-form" method="get">
            <label class="sr-only" for="q">Cari program</label><input id="q" name="q" type="search" value="{{ $search }}" placeholder="Cari nama atau kode program">
            <button class="button secondary"><x-icon name="search" :size="17" /> Cari</button>
        </form>
        <span class="result-count">{{ $programs->total() }} program{{ $search !== '' ? ' ditemukan' : '' }}</span>
    </div>
    <div class="panel">
        @forelse($programs as $program)
            <a class="directory-row" href="{{ route('program', $program) }}">
                <span><small class="code">Program {{ $program->code }}</small><strong>{{ $program->name }}</strong></span>
                <span class="summary-meta">{{ $program->activities_count }} kegiatan <x-icon name="arrow" :size="18" /></span>
            </a>
        @empty
            <p class="empty">Tidak ada program yang ditemukan.</p>
        @endforelse
    </div>
    <x-pager :items="$programs" />
</x-layout>
