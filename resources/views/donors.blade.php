<x-layout title="Donor">
    <x-cinematic.page-heading title="Donor" description="Donor dan proyek yang dapat Anda akses.">
        @can('create', \App\Models\Program::class)
            <a class="button primary" href="{{ route('donor.new') }}"><x-icon name="plus" :size="18" /> Donor baru</a>
        @endcan
    </x-cinematic.page-heading>

    <section aria-labelledby="donor-list-title">
        <div class="section-heading"><h2 id="donor-list-title">Daftar donor</h2><span class="total-label">{{ $donors->total() }} donor</span></div>
        <div class="panel">
            @forelse($donors as $donor)
                <a class="directory-row" href="{{ route('programs', ['donor' => $donor->id]) }}">
                    <strong>{{ $donor->name }}</strong>
                    <span class="summary-meta">{{ $donor->programs_count + $donor->additional_programs_count }} proyek <x-icon name="arrow" :size="18" /></span>
                </a>
            @empty
                <p class="empty">Belum ada donor yang dapat Anda akses.</p>
            @endforelse
        </div>
        <x-pager :items="$donors" />
    </section>
</x-layout>
