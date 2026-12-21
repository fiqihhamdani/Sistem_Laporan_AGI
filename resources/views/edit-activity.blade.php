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
            <div class="entry-field">
                <label for="activity-location">Lokasi</label>
                <input id="activity-location" name="location" value="{{ old('location', $activity->location) }}" maxlength="180"
                    @error('location') aria-invalid="true" aria-describedby="location-error" @enderror>
                <x-field-error name="location" />
            </div>
            <div class="form-grid entry-date-fields">
                <div class="entry-field">
                    <label for="activity-schedule">Jadwal</label>
                    <input id="activity-schedule" type="date" name="scheduled_on" value="{{ old('scheduled_on', $activity->scheduled_on?->format('Y-m-d')) }}"
                        @error('scheduled_on') aria-invalid="true" aria-describedby="scheduled_on-error" @enderror>
                    <x-field-error name="scheduled_on" />
                </div>
                <div class="entry-field">
                    <label for="activity-deadline">Tenggat dokumen</label>
                    <input id="activity-deadline" type="date" name="deadline" value="{{ old('deadline', $activity->deadline?->format('Y-m-d')) }}"
                        @error('deadline') aria-invalid="true" aria-describedby="deadline-error" @enderror>
                    <x-field-error name="deadline" />
                </div>
            </div>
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
