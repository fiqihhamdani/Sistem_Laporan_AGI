<x-layout :title="$activity->exists ? 'Ubah kegiatan' : 'Kegiatan baru'" section="Kegiatan">
    <header class="activity-entry-heading">
        <a class="back-link" href="{{ route('program', $program) }}" aria-label="Kembali ke program {{ $program->name }}">
            <span aria-hidden="true">←</span><span>{{ $program->name }}</span>
        </a>
        <h1>{{ $activity->exists ? 'Ubah kegiatan' : 'Kegiatan baru' }}</h1>
    </header>
    <div @class(['entry-layout', 'entry-layout-single' => $activity->exists])>
        <form class="panel entry-form form-stack activity-entry-form" method="post" action="{{ $activity->exists ? route('activity.save', [$program, $activity]) : route('activity.create', $program) }}">
            @csrf
            <h2>Informasi kegiatan</h2>
            <div class="entry-fields">
                <div class="entry-field">
                    <label for="activity-code">Kode kegiatan</label>
                    <input id="activity-code" name="code" value="{{ old('code', $activity->code) }}" required maxlength="32"
                        aria-describedby="{{ $errors->has('code') ? 'code-help code-error' : 'code-help' }}" @error('code') aria-invalid="true" @enderror>
                    <small id="code-help" class="muted">Unik dalam program ini.</small>
                    <x-field-error name="code" />
                </div>
                <div class="entry-field">
                    <label for="activity-name">Nama kegiatan</label>
                    <input id="activity-name" name="name" value="{{ old('name', $activity->name) }}" required maxlength="180"
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    <x-field-error name="name" />
                </div>
            </div>
            <fieldset class="activity-location-fields">
                <legend>Lokasi kegiatan</legend>
                <div class="form-grid entry-date-fields">
                    <div class="entry-field">
                        <label for="activity-village">Desa/Kelurahan</label>
                        <input id="activity-village" name="village" value="{{ old('village', $activity->village) }}" maxlength="180"
                            @error('village') aria-invalid="true" aria-describedby="village-error" @enderror>
                        <x-field-error name="village" />
                    </div>
                    <div class="entry-field">
                        <label for="activity-regency">Kabupaten/Kota</label>
                        <input id="activity-regency" name="regency" value="{{ old('regency', $activity->regency) }}" maxlength="180"
                            @error('regency') aria-invalid="true" aria-describedby="regency-error" @enderror>
                        <x-field-error name="regency" />
                    </div>
                </div>
                <div class="entry-field">
                    <label for="activity-location">Detail lokasi</label>
                    <input id="activity-location" name="location" value="{{ old('location', $activity->location) }}" maxlength="180"
                        aria-describedby="{{ $errors->has('location') ? 'location-help location-error' : 'location-help' }}"
                        @error('location') aria-invalid="true" @enderror>
                    <small id="location-help" class="muted">Alamat, nama tempat, atau titik kumpul.</small>
                    <x-field-error name="location" />
                </div>
            </fieldset>
            <div class="entry-field activity-deadline-field">
                <label for="activity-deadline">Tenggat dokumen (opsional)</label>
                <input id="activity-deadline" type="date" name="deadline" value="{{ old('deadline', $activity->deadline?->format('Y-m-d')) }}"
                    @error('deadline') aria-invalid="true" aria-describedby="deadline-error" @enderror>
                <x-field-error name="deadline" />
            </div>
            @unless($activity->exists)
                <p class="muted entry-schedule-note">Kepala Program Kerja menetapkan jadwal dan tim lapangan setelah kegiatan dibuat.</p>
            @endunless
            <div class="entry-actions">
                <a class="button secondary" href="{{ $activity->exists ? route('activity', $activity) : route('program', $program) }}">Batal</a>
                <button class="button primary" type="submit">Simpan kegiatan</button>
            </div>
        </form>
        @unless($activity->exists)
            <x-default-requirements />
        @endunless
    </div>
</x-layout>
