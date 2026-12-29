<x-layout title="Donor baru" section="Donor">
    <x-cinematic.page-heading title="Donor baru" description="Tambahkan donor sebelum membuat proyek." :back="route('donors')" back-label="Kembali ke donor" />
    <form class="panel form-panel form-stack" method="post" action="{{ route('donor.create') }}">
        @csrf
        <label>Nama donor
            <input name="name" value="{{ old('name') }}" required maxlength="180" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            <x-field-error name="name" />
        </label>
        <div class="entry-actions">
            <a class="button secondary" href="{{ route('donors') }}">Batal</a>
            <button class="button primary">Simpan dan lanjut ke proyek</button>
        </div>
    </form>
</x-layout>
