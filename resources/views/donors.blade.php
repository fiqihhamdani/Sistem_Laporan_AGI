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
                <div class="directory-row donor-directory-row">
                    <a class="project-directory-name text-link" href="{{ route('programs', ['donor' => $donor->id]) }}">
                        <strong>{{ $donor->name }}</strong>
                        <small class="muted">{{ $donor->programs_count + $donor->additional_programs_count }} proyek</small>
                    </a>
                    @can('manage', \App\Models\Donor::class)
                        <div class="actions">
                            <a class="button secondary" href="{{ route('donor.edit', $donor) }}" aria-label="Ubah donor {{ $donor->name }}">Ubah</a>
                            <a class="button secondary destructive-link" href="{{ route('donor.delete', $donor) }}" aria-label="Hapus donor {{ $donor->name }}">Hapus</a>
                        </div>
                    @endcan
                </div>
            @empty
                <p class="empty">Belum ada donor yang dapat Anda akses.</p>
            @endforelse
        </div>
        <x-pager :items="$donors" />
    </section>
</x-layout>
