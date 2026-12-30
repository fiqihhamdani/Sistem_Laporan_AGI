@props(['program', 'donors', 'accounts'])

@php
    $primary = $program->exists ? $program->fundings->firstWhere('donor_id', $program->donor_id) : null;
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

<div @class(['project-matrix-layout' => $program->exists, 'form-stack' => !$program->exists])>
    <div class="form-stack">
        <section class="panel entry-form form-stack" aria-labelledby="matrix-primary-title">
            <h2 id="matrix-primary-title">Pendanaan donor utama</h2>
            @if(!$program->exists || $program->donor)
                @if($program->exists)<p><strong>{{ $program->donor->name }}</strong></p>@endif
                <p class="muted">{{ $program->exists ? 'Donor ini digunakan dalam Itinerary. Isi periode pendanaan jika kedua tanggal sudah diketahui.' : 'Isi tanggal mulai dan selesai pendanaan donor utama.' }}</p>
                @foreach(['primary_starts_on' => 'Mulai pendanaan', 'primary_ends_on' => 'Selesai pendanaan'] as $name => $label)
                    @php
                        $stored = $name === 'primary_starts_on' ? $primary?->starts_on : $primary?->ends_on;
                        $value = old($name, $stored?->toDateString());
                    @endphp
                    <label>{{ $label }}
                        <input type="date" @required(!$program->exists) name="{{ $name }}" value="{{ is_scalar($value) ? $value : '' }}" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                        <x-field-error :name="$name" />
                    </label>
                @endforeach
            @else
                <p class="muted">Tetapkan donor utama sebelum mengisi pendanaan.</p>
                @can('manage', \App\Models\Program::class)
                    <a class="text-link" href="{{ route('program.edit', $program) }}">Ubah proyek</a>
                @endcan
            @endif
        </section>
        @if(!$program->exists || $program->donor)
            <x-project-matrix.group name="fundings" title="Donor tambahan" add-label="Tambah donor" :data-distinct-primary-donor="!$program->exists" :items="$fundings" :fields="[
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
    </div>
    <div class="form-stack">
        <x-project-matrix.group name="locations" title="Lokasi proyek" add-label="Tambah lokasi" :items="$program->exists ? $program->locations->toArray() : []" :fields="[
            'regency' => ['label' => 'Kabupaten/Kota', 'max' => 120],
            'district' => ['label' => 'Kecamatan', 'max' => 120],
            'village' => ['label' => 'Desa/Kelurahan', 'max' => 120],
            'details' => ['label' => 'Detail lokasi', 'type' => 'textarea', 'max' => 500],
        ]">
            <p class="muted">{{ $program->exists ? 'Isi rincian yang diketahui. Tambahkan baris untuk setiap lokasi.' : 'Isi minimal satu lokasi dengan Kabupaten/Kota. Tambahkan baris untuk lokasi lain.' }}</p>
        </x-project-matrix.group>
        {{ $coordinator ?? '' }}
        <x-project-matrix.group name="pics" title="PIC proyek" add-label="Tambah PIC" :items="$program->exists ? $program->pics->whereIn('role', array_keys(\App\Models\ProgramPic::ROLES))->values()->toArray() : collect(array_keys(\App\Models\ProgramPic::ROLES))->map(fn ($role) => ['role' => $role])->all()" :fields="[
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
</div>
