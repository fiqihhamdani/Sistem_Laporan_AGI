<x-layout title="Atur matriks proyek" section="Proyek">
    <x-cinematic.page-heading title="Atur matriks proyek" :description="$program->name" :back="route('program', $program)" back-label="Kembali ke proyek" />
    @php
        $revision = old('matrix_revision', $program->matrix_revision);
        $primary = $program->fundings->firstWhere('donor_id', $program->donor_id);
        $fundings = $program->fundings->where('donor_id', '!=', $program->donor_id)->map(fn ($funding) => [
            'donor_id' => $funding->donor_id,
            'starts_on' => $funding->starts_on?->toDateString(),
            'ends_on' => $funding->ends_on?->toDateString(),
        ])->values()->all();
        $accountNames = $accounts->mapWithKeys(fn ($account) => [
            $account->id => $account->name.' · '.$account->email.($account->active ? '' : ' (nonaktif)'),
        ])->all();
        $inactiveIds = $accounts->where('active', false)->pluck('id')->all();
    @endphp
    <form class="form-stack" method="post" action="{{ route('program.matrix.save', $program) }}">
        @csrf
        <input type="hidden" name="matrix_revision" value="{{ is_scalar($revision) ? $revision : $program->matrix_revision }}">
        @error('matrix_revision')
            <p class="field-error" role="alert">{{ $message }} <a class="text-link" href="{{ route('program.matrix', $program) }}">Muat ulang formulir</a></p>
        @enderror
        <div class="project-matrix-layout">
            <div class="form-stack">
                <section class="panel entry-form form-stack" aria-labelledby="matrix-primary-title">
                    <h2 id="matrix-primary-title">Donor utama</h2>
                    @if($program->donor)
                        <p><strong>{{ $program->donor->name }}</strong></p>
                        <p class="muted">Donor ini digunakan dalam Itinerary. Isi periode pendanaan jika kedua tanggal sudah diketahui.</p>
                        @foreach(['primary_starts_on' => 'Mulai pendanaan', 'primary_ends_on' => 'Selesai pendanaan'] as $name => $label)
                            @php
                                $stored = $name === 'primary_starts_on' ? $primary?->starts_on : $primary?->ends_on;
                                $value = old($name, $stored?->toDateString());
                            @endphp
                            <label>{{ $label }}
                                <input type="date" name="{{ $name }}" value="{{ is_scalar($value) ? $value : '' }}" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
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
                @if($program->donor)
                    <x-project-matrix.group name="fundings" title="Donor tambahan" add-label="Tambah donor" :items="$fundings" :fields="[
                        'donor_id' => ['label' => 'Donor', 'options' => $donors->pluck('name', 'id')->all()],
                        'starts_on' => ['label' => 'Mulai pendanaan', 'type' => 'date'],
                        'ends_on' => ['label' => 'Selesai pendanaan', 'type' => 'date'],
                    ]">
                        <p class="muted">Tambahkan donor lain yang mendanai proyek ini. Setiap donor dapat memiliki periode sendiri.</p>
                        <p><a class="text-link" href="{{ route('program.matrix.donor.new', $program) }}">Daftarkan donor baru</a></p>
                    </x-project-matrix.group>
                @endif
            </div>
            <div class="form-stack">
                <x-project-matrix.group name="locations" title="Lokasi proyek" add-label="Tambah lokasi" :items="$program->locations->toArray()" :fields="[
                    'regency' => ['label' => 'Kabupaten/Kota', 'max' => 120],
                    'district' => ['label' => 'Kecamatan', 'max' => 120],
                    'village' => ['label' => 'Desa/Kelurahan', 'max' => 120],
                    'details' => ['label' => 'Detail lokasi', 'type' => 'textarea', 'max' => 500],
                ]">
                    <p class="muted">Isi rincian yang diketahui. Tambahkan baris untuk setiap lokasi.</p>
                </x-project-matrix.group>
                <x-project-matrix.group name="pics" title="PIC proyek" add-label="Tambah PIC" :items="$program->pics->toArray()" :fields="[
                    'role' => ['label' => 'Peran PIC', 'options' => \App\Models\ProgramPic::ROLES],
                    'user_id' => ['label' => 'Akun PIC', 'options' => $accountNames, 'unavailable' => $inactiveIds],
                    'note' => ['label' => 'Catatan tugas', 'type' => 'textarea', 'max' => 500],
                ]">
                    <p class="muted">Tetapkan satu Koord dan tambahkan anggota PO, FINC, atau MEL sesuai kebutuhan. Penunjukan ini mencatat tanggung jawab proyek.</p>
                </x-project-matrix.group>
            </div>
        </div>
        <div class="entry-actions">
            <a class="button secondary" href="{{ route('program', $program) }}">Batal</a>
            <button class="button primary">Simpan matriks proyek</button>
        </div>
    </form>
</x-layout>
