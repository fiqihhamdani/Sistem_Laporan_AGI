@props(['activities', 'showProgram' => false])
<div class="table-wrap">
    <table class="activity-table">
        <caption class="sr-only">Kegiatan dan progres dokumen</caption>
        <thead><tr><th scope="col">Kegiatan</th><th scope="col">Status</th><th scope="col">Jadwal</th><th scope="col">Sebelum kegiatan</th><th scope="col">Sesudah kegiatan</th></tr></thead>
        <tbody>
            @forelse($activities as $activity)
                <tr>
                    <th class="activity-name" scope="row">
                        <small class="code activity-code">{{ $activity->code }}</small>
                        <a href="{{ route('activity', $activity) }}">{{ $activity->name }}</a>
                        @if($showProgram)<small class="muted">{{ $activity->program->name }}</small>@endif
                    </th>
                    <td data-label="Status" class="activity-status"><x-status :state="$activity->status()" :label="\App\Models\Activity::STATUSES[$activity->status()]" /></td>
                    <td data-label="Jadwal" class="activity-date">{{ $activity->scheduled_on?->translatedFormat('d M Y') ?? '—' }}</td>
                    @foreach(['before', 'after'] as $phase)
                        <td class="activity-progress" data-label="{{ $activity->stage($phase)->label() }}"><x-progress :stage="$activity->stage($phase)" compact /></td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="5" class="empty">Tidak ada kegiatan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
