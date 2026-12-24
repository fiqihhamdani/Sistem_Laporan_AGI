<x-layout title="Program">
    <x-cinematic.page-heading title="Program" description="Program dan tim yang dapat Anda akses.">
        @can('create', \App\Models\Program::class)<a href="{{ route('program.new') }}" class="button primary"><x-icon name="plus" :size="18" /> Program baru</a>@endcan
    </x-cinematic.page-heading>
    <div class="catalog-layout">
        <aside class="panel catalog-filters" aria-labelledby="program-search">
            <h2 id="program-search">Cari program</h2>
            <form class="search-form" method="get">
                <label>Nama program<input name="q" type="search" value="{{ $search }}" placeholder="Cari nama program"></label>
                <button class="button secondary"><x-icon name="search" :size="17" /> Cari</button>
                @if($search !== '')<a class="text-link" href="{{ route('programs') }}">Hapus pencarian</a>@endif
            </form>
        </aside>
        <section class="catalog-main" aria-labelledby="program-results">
            <header><h2 id="program-results">Daftar program</h2><span class="result-count">{{ $programs->total() }} program{{ $search !== '' ? ' ditemukan' : '' }}</span></header>
            <div class="panel">
                @forelse($programs as $program)
                    <a class="directory-row" href="{{ route('program', $program) }}">
                        <strong>{{ $program->name }}</strong>
                        <span class="summary-meta">{{ $program->activities_count }} kegiatan <x-icon name="arrow" :size="18" /></span>
                    </a>
                @empty
                    <p class="empty">Tidak ada program yang ditemukan.</p>
                @endforelse
            </div>
            <x-pager :items="$programs" />
        </section>
    </div>
</x-layout>
