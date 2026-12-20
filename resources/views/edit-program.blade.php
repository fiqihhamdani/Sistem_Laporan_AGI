<x-layout :title="$program->exists ? 'Ubah program' : 'Program baru'" section="Program">
    <a class="back-link" href="{{ $program->exists ? route('program', $program) : route('programs') }}">← Kembali ke program</a>
    <div class="page-heading entry-heading"><h1>{{ $program->exists ? 'Ubah program' : 'Program baru' }}</h1></div>
    <div @class(['entry-layout', 'entry-layout-single' => $program->exists])>
        <form class="panel entry-form form-stack" method="post" @unless($program->exists) data-program-draft @endunless action="{{ $program->exists ? route('program.save', $program) : route('program.create') }}">
            @csrf
            <h2>Identitas program</h2>
            <div class="entry-fields">
                <label>Kode program
                    <input name="code" value="{{ old('code', $program->code) }}" required maxlength="32" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                    <x-field-error name="code" />
                </label>
                <label>Nama program
                    <input name="name" value="{{ old('name', $program->name) }}" required maxlength="180" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    <x-field-error name="name" />
                </label>
            </div>
            <label>Deskripsi
                <span class="description-meta"><small class="muted">Opsional</small><small class="muted" data-description-count hidden></small></span>
                <textarea name="description" rows="5" maxlength="5000" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $program->description) }}</textarea>
                <x-field-error name="description" />
            </label>
            <div class="entry-actions">
                <a class="button secondary" href="{{ $program->exists ? route('program', $program) : route('programs') }}">Batal</a>
                <button class="button primary">Simpan program</button>
            </div>
        </form>
        @unless($program->exists)
            <aside class="program-form-context">
                <section class="panel program-preview" data-program-preview aria-labelledby="program-preview-title" hidden>
                    <h2 id="program-preview-title">Pratinjau di daftar program</h2>
                    <div>
                        <span class="code" data-program-code hidden></span>
                        <strong data-program-name></strong>
                        <small data-program-description hidden></small>
                    </div>
                </section>
                <x-default-requirements />
            </aside>
        @endunless
    </div>
</x-layout>
