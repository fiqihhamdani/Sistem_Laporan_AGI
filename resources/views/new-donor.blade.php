<x-layout title="Donor baru" section="Donor">
    @php $back = $program ? route('program.matrix', $program) : route('donors'); @endphp
    <x-cinematic.page-heading title="Donor baru"
        :description="$program ? 'Daftarkan donor untuk proyek '.$program->name.'.' : 'Tambahkan donor sebelum membuat proyek.'"
        :back="$back" :back-label="$program ? 'Kembali ke matriks proyek' : 'Kembali ke donor'" />
    <form class="panel form-panel form-stack" method="post" action="{{ $program ? route('program.matrix.donor.create', $program) : route('donor.create') }}">
        @csrf
        <label>Nama donor
            <input name="name" value="{{ old('name') }}" required maxlength="180" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            <x-field-error name="name" />
        </label>
        <div class="entry-actions">
            <a class="button secondary" href="{{ $back }}">Batal</a>
            <button class="button primary">{{ $program ? 'Simpan donor' : 'Simpan dan lanjut ke proyek' }}</button>
        </div>
    </form>
</x-layout>
