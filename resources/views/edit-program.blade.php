<x-layout :title="$program->exists ? 'Ubah proyek' : 'Proyek baru'" section="Proyek">
    <a class="back-link" href="{{ $program->exists ? route('program', $program) : route('programs') }}">← Kembali ke proyek</a>
    <x-cinematic.page-heading class="entry-heading" :title="$program->exists ? 'Ubah proyek' : 'Proyek baru'" />
    <form @class(['form-stack' => !$program->exists, 'entry-layout entry-layout-single' => $program->exists]) method="post"
        @unless($program->exists) data-program-draft @endunless
        action="{{ $program->exists ? route('program.save', $program) : route('program.create') }}">
        @csrf
        <section class="panel entry-form form-stack" aria-labelledby="project-identity-title">
            <h2 id="project-identity-title">Identitas proyek</h2>
            <div @class(['form-stack', 'project-identity-grid' => !$program->exists])>
                <div class="form-stack">
                    <label>Donor utama
                        @php $donorRequired = !$program->exists || $program->donor_id !== null; @endphp
                        <select name="donor_id" @if($donorRequired) required @endif @error('donor_id') aria-invalid="true" aria-describedby="donor_id-error" @enderror>
                            <option value="">{{ $donorRequired ? 'Pilih donor utama' : 'Belum ditetapkan' }}</option>
                            @foreach($donors as $donor)
                                <option value="{{ $donor->id }}" @selected((string) old('donor_id', $selectedDonor) === (string) $donor->id)>{{ $donor->name }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="donor_id" />
                    </label>
                    @if($program->exists)
                        <a class="text-link" href="{{ route('donors') }}">Daftar donor</a>
                    @else
                        <a class="text-link" href="{{ route('donor.new') }}">Daftarkan donor</a>
                    @endif
                </div>
                <label>Nama proyek
                    <input name="name" value="{{ old('name', $program->name) }}" required maxlength="180" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    <x-field-error name="name" />
                </label>
            </div>
            <div @class(['form-stack', 'project-identity-grid' => !$program->exists])>
                <fieldset class="form-stack" data-project-period>
                    <legend>Periode proyek</legend>
                    @php $datesRequired = !$program->exists || $program->starts_on !== null; @endphp
                    <div class="entry-date-fields form-grid">
                        <label>Tanggal mulai proyek
                            <input type="date" id="starts_on" name="starts_on" value="{{ old('starts_on', $program->starts_on?->toDateString()) }}"
                                @required($datesRequired) @error('starts_on') aria-invalid="true" aria-describedby="starts_on-error" @enderror>
                            <x-field-error name="starts_on" />
                        </label>
                        <label>Tanggal selesai proyek
                            <input type="date" id="ends_on" name="ends_on" value="{{ old('ends_on', $program->ends_on?->toDateString()) }}"
                                @required($datesRequired) @error('ends_on') aria-invalid="true" aria-describedby="ends_on-error" @enderror>
                            <x-field-error name="ends_on" />
                        </label>
                    </div>
                    <output class="muted" for="starts_on ends_on" data-project-duration aria-live="polite" hidden></output>
                    <small class="muted">Durasi mencakup tanggal mulai dan tanggal selesai.</small>
                </fieldset>
                <label>Deskripsi
                    <span class="description-meta"><small class="muted">Opsional</small><small class="muted" data-description-count hidden></small></span>
                    <textarea name="description" rows="{{ $program->exists ? 5 : 3 }}" maxlength="5000" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $program->description) }}</textarea>
                    <x-field-error name="description" />
                </label>
            </div>
        </section>
        @unless($program->exists)
            <section class="form-stack" aria-labelledby="project-matrix-title">
                <header class="matrix-form-heading">
                    <h2 id="project-matrix-title">Matriks proyek</h2>
                    <p class="muted">Wajib diisi. Lengkapi pendanaan donor utama, lokasi, Koord, dan PIC PO, FINC, serta MEL.</p>
                </header>
                <x-project-matrix.fields :$program :$donors :$accounts>
                    <x-slot:coordinator>
                        <section class="panel entry-form form-stack" aria-labelledby="matrix-coordinator-title">
                            <h2 id="matrix-coordinator-title">Koord (Kepala Program)</h2>
                            <x-project-matrix.coordinator-fields :$heads required />
                        </section>
                    </x-slot:coordinator>
                </x-project-matrix.fields>
            </section>
        @endunless
        <div class="entry-actions form-submit-actions project-form-actions">
            <a class="button secondary" href="{{ $program->exists ? route('program', $program) : route('programs') }}">Batal</a>
            <button class="button primary" type="submit"><x-icon name="check" :size="17" /> Simpan proyek</button>
        </div>
    </form>
</x-layout>
