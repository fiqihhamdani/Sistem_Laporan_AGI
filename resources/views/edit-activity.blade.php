<x-layout :title="$activity->exists ? 'Ubah kegiatan' : 'Kegiatan baru'" section="Kegiatan">
    <a class="back-link" href="{{ route('program', $program) }}">← Kembali ke program</a>
    <div class="page-heading entry-heading">
        <div><h1>{{ $activity->exists ? 'Ubah kegiatan' : 'Kegiatan baru' }}</h1><p class="muted">{{ $program->name }}</p></div>
    </div>
    <div @class(['entry-layout', 'entry-layout-single' => $activity->exists])>
        <form class="panel entry-form form-stack" method="post" action="{{ $activity->exists ? route('activity.save', [$program, $activity]) : route('activity.create', $program) }}">
            @csrf
            <h2>Informasi kegiatan</h2>
            <div class="entry-fields">
                <label>Kode kegiatan
                    <input name="code" value="{{ old('code', $activity->code) }}" required maxlength="32" aria-describedby="code-help @error('code') code-error @enderror" @error('code') aria-invalid="true" @enderror>
                    <small id="code-help" class="muted">Unik dalam program ini.</small>
                    <x-field-error name="code" />
                </label>
                <label>Nama kegiatan
                    <input name="name" value="{{ old('name', $activity->name) }}" required maxlength="180" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    <x-field-error name="name" />
                </label>
            </div>
            <label>Lokasi
                <input name="location" value="{{ old('location', $activity->location) }}" maxlength="180" @error('location') aria-invalid="true" aria-describedby="location-error" @enderror>
                <x-field-error name="location" />
            </label>
            <div class="form-grid entry-date-fields">
                <label>Jadwal
                    <input type="date" name="scheduled_on" value="{{ old('scheduled_on', $activity->scheduled_on?->format('Y-m-d')) }}" @error('scheduled_on') aria-invalid="true" aria-describedby="scheduled_on-error" @enderror>
                    <x-field-error name="scheduled_on" />
                </label>
                <label>Tenggat dokumen
                    <input type="date" name="deadline" value="{{ old('deadline', $activity->deadline?->format('Y-m-d')) }}" @error('deadline') aria-invalid="true" aria-describedby="deadline-error" @enderror>
                    <x-field-error name="deadline" />
                </label>
            </div>
            <div class="entry-actions">
                <a class="button secondary" href="{{ $activity->exists ? route('activity', $activity) : route('program', $program) }}">Batal</a>
                <button class="button primary">Simpan kegiatan</button>
            </div>
        </form>
        @unless($activity->exists)
            <x-default-requirements />
        @endunless
    </div>
</x-layout>
