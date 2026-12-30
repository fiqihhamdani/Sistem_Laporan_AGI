@props(['program', 'donors', 'accounts'])

@php
    $fundings = ($program->exists ? $program->fundings : collect())->where('donor_id', '!=', $program->donor_id)->map(fn ($funding) => [
        'donor_id' => $funding->donor_id,
        'starts_on' => $funding->starts_on?->toDateString(),
        'ends_on' => $funding->ends_on?->toDateString(),
    ])->values()->all();
    $accountNames = $accounts->mapWithKeys(fn ($account) => [
        $account->id => $account->name.' · '.$account->email.($account->active ? '' : ' (nonaktif)'),
    ])->all();
    $inactiveIds = $accounts->where('active', false)->pluck('id')->all();
@endphp

<div @class(['project-matrix-layout', 'project-matrix-create' => !$program->exists])>
    @if(!$program->exists || $program->donor)
        <x-project-matrix.group name="fundings" title="Donor tambahan" class="matrix-funding-panel" add-label="Tambah donor pendamping" :data-distinct-primary-donor="!$program->exists" :items="$fundings" :fields="[
            'donor_id' => ['label' => 'Donor', 'options' => $donors->pluck('name', 'id')->all()],
            'starts_on' => ['label' => 'Mulai pendanaan', 'type' => 'date'],
            'ends_on' => ['label' => 'Selesai pendanaan', 'type' => 'date'],
        ]">
            <p class="muted">{{ $program->exists ? 'Tambahkan donor lain yang mendanai proyek ini. Setiap donor dapat memiliki periode sendiri.' : 'Opsional. Jika ada donor tambahan, isi juga periode pendanaannya.' }}</p>
            @if($program->exists)
                <p><a class="text-link" href="{{ route('program.matrix.donor.new', $program) }}">Daftarkan donor baru</a></p>
            @endif
        </x-project-matrix.group>
    @endif
    <x-project-matrix.group name="locations" title="Lokasi proyek" add-label="Tambah lokasi" :items="$program->exists ? $program->locations->toArray() : []" :fields="[
        'regency' => ['label' => 'Kabupaten/Kota', 'max' => 120],
        'district' => ['label' => 'Kecamatan', 'max' => 120],
        'village' => ['label' => 'Desa/Kelurahan', 'max' => 120],
        'details' => ['label' => 'Detail lokasi', 'type' => 'textarea', 'max' => 500],
    ]">
        <p class="muted">{{ $program->exists ? 'Isi rincian yang diketahui. Tambahkan baris untuk setiap lokasi.' : 'Isi minimal satu lokasi dengan Kabupaten/Kota. Tambahkan baris untuk lokasi lain.' }}</p>
    </x-project-matrix.group>
    {{ $coordinator ?? '' }}
    <x-project-matrix.group name="pics" title="PIC proyek" class="matrix-team-panel" add-label="Tambah PIC" :items="$program->exists ? $program->pics->whereIn('role', array_keys(\App\Models\ProgramPic::ROLES))->values()->toArray() : collect(array_keys(\App\Models\ProgramPic::ROLES))->map(fn ($role) => ['role' => $role])->all()" :fields="[
        'role' => ['label' => 'Peran PIC', 'options' => \App\Models\ProgramPic::ROLES],
        'user_id' => ['label' => 'Akun PIC', 'options' => $accountNames, 'unavailable' => $inactiveIds],
        'note' => ['label' => 'Catatan tugas', 'type' => 'textarea', 'max' => 500],
    ]">
        @if($program->exists)
            <p class="muted">Koord (Kepala Program) {{ $program->heads->pluck('name')->join(', ') ?: 'belum ditunjuk' }}.
                <a class="text-link" href="{{ route('program.team', $program) }}">Tentukan Koord</a>
            </p>
        @endif
        <p class="muted">{{ $program->exists ? 'Tambahkan anggota PO, FINC, atau MEL sesuai kebutuhan.' : 'Pilih minimal satu akun untuk masing-masing peran PO, FINC, dan MEL.' }}</p>
    </x-project-matrix.group>
</div>
