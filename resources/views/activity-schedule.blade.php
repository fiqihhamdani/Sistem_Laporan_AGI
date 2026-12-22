@php
    $title = $proposing ? 'Usulkan jadwal' : 'Atur jadwal';
    $start = $proposing ? $proposal?->proposed_on : $activity->scheduled_on?->toDateString();
    $end = $proposing ? $proposal?->proposed_until : $activity->scheduled_until?->toDateString();
@endphp
<x-layout :$title section="Kegiatan">
    <header class="activity-entry-heading">
        <a class="back-link" href="{{ route('activity', $activity) }}"><span aria-hidden="true">←</span><span>{{ $activity->name }}</span></a>
        <h1>{{ $title }}</h1>
    </header>

    <div @class(['entry-layout', 'entry-layout-single' => $proposing])>
        <form class="panel entry-form form-stack activity-entry-form" method="post"
            action="{{ route($proposing ? 'activity.proposal.save' : 'activity.schedule.save', $activity) }}">
            @csrf
            <h2>{{ $proposing ? 'Tanggal yang diusulkan' : 'Tanggal rencana pelaksanaan' }}</h2>
            <div class="activity-planning-context">
                <strong>Jadwal resmi</strong>
                <span>{{ $activity->scheduleLabel() }}</span>
            </div>
            @if($proposing)
                <p class="muted entry-schedule-note">Kepala Program Kerja akan meninjau usulan Anda dan menetapkan jadwal resmi.</p>
            @endif
            <div class="form-grid entry-date-fields">
                <div class="entry-field">
                    <label for="scheduled-on">Tanggal mulai kegiatan</label>
                    <input id="scheduled-on" type="date" name="scheduled_on" value="{{ old('scheduled_on', $start) }}" required
                        @error('scheduled_on') aria-invalid="true" aria-describedby="scheduled_on-error" @enderror>
                    <x-field-error name="scheduled_on" />
                </div>
                <div class="entry-field">
                    <label for="scheduled-until">Tanggal selesai kegiatan</label>
                    <input id="scheduled-until" type="date" name="scheduled_until" value="{{ old('scheduled_until', $end) }}" required
                        @error('scheduled_until') aria-invalid="true" aria-describedby="scheduled_until-error" @enderror>
                    <x-field-error name="scheduled_until" />
                </div>
            </div>
            <div class="entry-actions">
                <a class="button secondary" href="{{ route('activity', $activity) }}">Batal</a>
                <button class="button primary" type="submit">{{ $proposing ? 'Kirim usulan' : 'Simpan jadwal resmi' }}</button>
            </div>
        </form>

        @unless($proposing)
            <section class="entry-requirements" aria-labelledby="staff-proposals">
                <header>
                    <span class="entry-requirements-icon"><x-icon name="calendar" :size="20" /></span>
                    <h2 id="staff-proposals">Usulan Staf Lapangan</h2>
                </header>
                <ul class="schedule-proposals" role="list">
                    @forelse($proposals as $person)
                        <li>
                            <div>
                                <strong>{{ $person->name }}</strong>
                                <p class="muted">
                                    {{ \Illuminate\Support\Carbon::parse($person->pivot->proposed_on)->translatedFormat('d M Y') }}
                                    @if($person->pivot->proposed_on !== $person->pivot->proposed_until)
                                        – {{ \Illuminate\Support\Carbon::parse($person->pivot->proposed_until)->translatedFormat('d M Y') }}
                                    @endif
                                </p>
                            </div>
                            <form method="post" action="{{ route('activity.schedule.save', $activity) }}">
                                @csrf
                                <input type="hidden" name="scheduled_on" value="{{ $person->pivot->proposed_on }}">
                                <input type="hidden" name="scheduled_until" value="{{ $person->pivot->proposed_until }}">
                                <button type="submit" class="button secondary" aria-label="Tetapkan usulan {{ $person->name }}">Tetapkan usulan</button>
                            </form>
                        </li>
                    @empty
                        <li class="muted">Belum ada usulan dari staf yang ditugaskan.</li>
                    @endforelse
                </ul>
            </section>
        @endunless
    </div>
</x-layout>
