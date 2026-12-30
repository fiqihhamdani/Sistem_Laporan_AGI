<x-layout title="Atur matriks proyek" section="Proyek">
    <x-cinematic.page-heading title="Atur matriks proyek" :description="$program->name" :back="route('program', $program)" back-label="Kembali ke proyek" />
    @php
        $revision = old('matrix_revision', $program->matrix_revision);
    @endphp
    <form class="form-stack" method="post" action="{{ route('program.matrix.save', $program) }}">
        @csrf
        <input type="hidden" name="matrix_revision" value="{{ is_scalar($revision) ? $revision : $program->matrix_revision }}">
        @error('matrix_revision')
            <p class="field-error" role="alert">{{ $message }} <a class="text-link" href="{{ route('program.matrix', $program) }}">Muat ulang formulir</a></p>
        @enderror
        <x-project-matrix.fields :$program :$donors :$accounts />
        <div class="entry-actions form-submit-actions">
            <a class="button secondary" href="{{ route('program', $program) }}">Batal</a>
            <button class="button primary" type="submit"><x-icon name="check" :size="17" /> Simpan matriks proyek</button>
        </div>
    </form>
</x-layout>
