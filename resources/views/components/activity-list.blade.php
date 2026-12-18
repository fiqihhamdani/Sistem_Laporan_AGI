@props(['activities', 'showProgram' => false])
<div class="activity-list">
    @forelse($activities as $activity)
        <article class="activity-row">
            <div class="activity-row-title">
                @if($showProgram)<small class="code">Program {{ $activity->program->code }}</small>@endif
                <a href="{{ route('activity', $activity) }}">{{ $activity->name }} <x-icon name="chevron" :size="15" /></a>
                <x-status :state="$activity->status()" :label="\App\Models\Activity::STATUSES[$activity->status()]" />
                @if($activity->scheduled_on)<small class="muted">{{ $activity->scheduled_on->translatedFormat('d M Y') }}</small>@endif
            </div>
            @foreach(['before', 'after'] as $phase)
                <x-progress :stage="$activity->stage($phase)" />
            @endforeach
        </article>
    @empty
        <p class="empty">Tidak ada kegiatan.</p>
    @endforelse
</div>
