<x-layout :title="$activity->exists ? 'Ubah kegiatan' : 'Kegiatan baru'" section="Kegiatan">
    <a class="back-link" href="{{ route('program', $program) }}">← Program {{ $program->code }}</a>
    <div class="page-heading"><h1>{{ $activity->exists ? 'Ubah kegiatan' : 'Kegiatan baru' }}</h1></div>
    <form class="panel form-panel form-stack" method="post" action="{{ $activity->exists ? route('activity.save', [$program, $activity]) : route('activity.create', $program) }}">
        @csrf
        <label>Nama kegiatan<input name="name" value="{{ old('name', $activity->name) }}" required maxlength="180"></label>
        <label>Lokasi<input name="location" value="{{ old('location', $activity->location) }}" maxlength="180"></label>
        <div class="form-grid">
            <label>Jadwal<input type="date" name="scheduled_on" value="{{ old('scheduled_on', $activity->scheduled_on?->format('Y-m-d')) }}"></label>
            <label>Tenggat dokumen<input type="date" name="deadline" value="{{ old('deadline', $activity->deadline?->format('Y-m-d')) }}"></label>
        </div>
        <button class="button primary">Simpan kegiatan</button>
    </form>
    @unless($activity->exists)
        <x-default-requirements />
    @endunless
</x-layout>
