<x-layout :title="$program->exists ? 'Ubah program' : 'Program baru'" section="Program">
    <a class="back-link" href="{{ $program->exists ? route('program', $program) : route('programs') }}">← Kembali ke program</a>
    <div class="page-heading"><h1>{{ $program->exists ? 'Ubah program' : 'Program baru' }}</h1></div>
    <form class="panel form-panel form-stack" method="post" action="{{ $program->exists ? route('program.save', $program) : route('program.create') }}">
        @csrf
        <label>Kode program<input name="code" value="{{ old('code', $program->code) }}" required maxlength="32"></label>
        <label>Nama program<input name="name" value="{{ old('name', $program->name) }}" required maxlength="180"></label>
        <label>Deskripsi<textarea name="description" rows="4" maxlength="5000">{{ old('description', $program->description) }}</textarea></label>
        <button class="button primary">Simpan program</button>
    </form>
    @unless($program->exists)
        <x-default-requirements />
    @endunless
</x-layout>
