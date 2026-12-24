<x-layout title="Tentukan Kepala Program" section="Program">
    <a class="back-link" href="{{ route('program', $program) }}">← {{ $program->name }}</a>
    <x-cinematic.page-heading title="Tentukan Kepala Program" :description="$program->name" />
    <form class="panel form-panel form-stack" method="post" action="{{ route('program.assign', $program) }}">
        @csrf
        <fieldset>
            <legend>Kepala Program Kerja aktif</legend>
            <p class="muted entry-schedule-note">Kepala Program Kerja yang dipilih dapat mengatur jadwal dan staf pada setiap kegiatan program ini.</p>
            @forelse($heads as $person)
                <label class="checkbox activity-staff-option"><input type="checkbox" name="users[]" value="{{ $person->id }}" @checked(in_array($person->id, (array) old('users', $assigned)))> {{ $person->name }}</label>
            @empty
                <p class="muted entry-schedule-note">Belum ada akun Kepala Program Kerja aktif.</p>
            @endforelse
            <x-field-error name="users" />
        </fieldset>
        <button class="button primary">Simpan penugasan</button>
    </form>
</x-layout>
