@php
    $title = $donor->exists ? 'Ubah donor' : 'Donor baru';
    $back = $program ? route('program.matrix', $program) : route('donors');
    $action = $donor->exists ? route('donor.update', $donor)
        : ($program ? route('program.matrix.donor.create', $program) : route('donor.create'));
@endphp

<x-layout :$title section="Donor">
    <x-cinematic.page-heading :$title
        :description="$program ? 'Daftarkan donor untuk proyek '.$program->name.'.' : null"
        :back="$back" :back-label="$program ? 'Kembali ke matriks proyek' : 'Kembali ke donor'" />
    <div class="entry-layout">
        <form class="panel entry-form form-stack" method="post" action="{{ $action }}">
            @csrf
            @if($donor->exists) @method('PATCH') @endif
            <h2>Identitas donor</h2>
            <label>Nama donor
                <input name="name" value="{{ old('name', $donor->name) }}" required maxlength="180"
                    aria-describedby="donor-name-help @error('name') name-error @enderror" @error('name') aria-invalid="true" @enderror>
                <small class="muted" id="donor-name-help">Gunakan nama resmi agar donor mudah ditemukan saat memilih pendanaan proyek.</small>
                <x-field-error name="name" />
            </label>
            <div class="entry-actions form-submit-actions">
                <a class="button secondary" href="{{ $back }}">Batal</a>
                <button class="button primary" type="submit">
                    <span>{{ $donor->exists ? 'Simpan perubahan' : ($program ? 'Simpan dan kembali ke matriks' : 'Simpan dan lanjut ke proyek') }}</span>
                    <x-icon :name="$donor->exists ? 'check' : 'arrow'" :size="17" />
                </button>
            </div>
        </form>

        <aside class="panel entry-form form-stack" aria-labelledby="recent-donors-title">
            <h2 id="recent-donors-title">Donor yang baru didaftarkan</h2>
            <p class="muted">Periksa nama yang sudah tercatat sebelum mendaftarkan donor.</p>
            @forelse($recentDonors as $recent)
                <a class="directory-row" href="{{ route('programs', ['donor' => $recent->id]) }}">
                    <strong>{{ $recent->name }}</strong>
                    <x-icon name="arrow" :size="16" />
                </a>
            @empty
                <p class="muted">Daftar donor masih kosong.</p>
            @endforelse
            @if($recentDonors->isNotEmpty())
                <a class="text-link" href="{{ route('donors') }}">Lihat semua donor</a>
            @endif
        </aside>
    </div>
</x-layout>
