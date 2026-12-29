<x-layout title="Proyek">
    <x-cinematic.page-heading title="Proyek" description="Proyek dan tim yang dapat Anda akses.">
        @can('create', \App\Models\Program::class)
            <a href="{{ route('program.new', $selectedDonor ? ['donor' => $selectedDonor->id] : []) }}" class="button primary"><x-icon name="plus" :size="18" /> Proyek baru</a>
        @endcan
    </x-cinematic.page-heading>
    <div class="catalog-layout">
        <aside class="panel catalog-filters" aria-labelledby="program-search">
            <h2 id="program-search">Cari proyek</h2>
            <form class="form-stack" method="get">
                <label>Nama proyek<input name="q" type="search" value="{{ $search }}" placeholder="Cari nama proyek"></label>
                @if($donors->isNotEmpty())
                    <label>Donor
                        <select name="donor">
                            <option value="">Semua donor</option>
                            @foreach($donors as $donor)
                                <option value="{{ $donor->id }}" @selected($selectedDonor?->is($donor))>{{ $donor->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <button class="button secondary"><x-icon name="search" :size="17" /> Cari</button>
                @if($search !== '' || $selectedDonor)<a class="text-link" href="{{ route('programs') }}">Hapus filter</a>@endif
            </form>
        </aside>
        <section class="catalog-main" aria-labelledby="program-results">
            <header><h2 id="program-results">Daftar proyek</h2><span class="result-count">{{ $programs->total() }} proyek</span></header>
            <div class="panel">
                @forelse($programs as $program)
                    <a class="directory-row" href="{{ route('program', $program) }}">
                        <span class="project-directory-name"><strong>{{ $program->name }}</strong><small class="muted">{{ $program->fundings->pluck('donor.name')->prepend($program->donor?->name)->filter()->unique()->join(', ') ?: 'Donor belum ditetapkan' }}</small></span>
                        <span class="summary-meta">{{ $program->activities_count }} kegiatan <x-icon name="arrow" :size="18" /></span>
                    </a>
                @empty
                    <p class="empty">Tidak ada proyek yang ditemukan.</p>
                @endforelse
            </div>
            <x-pager :items="$programs" />
        </section>
    </div>
</x-layout>
