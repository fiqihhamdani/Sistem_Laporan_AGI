<x-layout title="Atur tim lapangan" section="Kegiatan">
    <header class="activity-entry-heading">
        <a class="back-link" href="{{ route('activity', $activity) }}"><span aria-hidden="true">←</span><span>{{ $activity->name }}</span></a>
        <h1>Atur tim lapangan</h1>
    </header>

    <div class="entry-layout entry-layout-single">
        <form class="panel entry-form form-stack activity-entry-form" method="post" action="{{ route('activity.team.save', $activity) }}">
            @csrf
            <fieldset>
                <legend>Staf Lapangan aktif</legend>
                <p class="muted entry-schedule-note">Pilih anggota tim dari program {{ $activity->program->name }}.</p>
                @forelse($staff as $person)
                    <label class="checkbox activity-staff-option">
                        <input type="checkbox" name="staff[]" value="{{ $person->id }}" @checked(in_array($person->id, (array) old('staff', $assigned)))>
                        <span>{{ $person->name }}</span>
                    </label>
                @empty
                    <p class="muted entry-schedule-note">Manager Program atau Manager MEL dapat menugaskan Staf Lapangan dari halaman program.</p>
                @endforelse
                <x-field-error name="staff" />
            </fieldset>
            <div class="entry-actions">
                <a class="button secondary" href="{{ route('activity', $activity) }}">Batal</a>
                <button class="button primary" type="submit">Simpan tim lapangan</button>
            </div>
        </form>
    </div>
</x-layout>
