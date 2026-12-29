@props(['programs'])

<section class="section" id="progres-kegiatan">
    <div class="section-heading"><h2>Progres per proyek</h2><a class="text-link" href="{{ route('programs') }}">Daftar proyek <x-icon name="arrow" :size="16" /></a></div>
    <div class="program-ledger">
        @forelse($programs as $program)
            <details class="program-panel" @if($loop->first) open @endif>
                <summary>
                    <span class="program-summary"><strong>{{ $program->name }}</strong></span>
                    <span class="summary-meta">{{ $program->activities->count() }} kegiatan <x-icon name="down" :size="17" /></span>
                </summary>
                <div class="details-body">
                    <div class="program-counts">
                        @foreach(\App\Models\Activity::STATUSES as $key => $label)
                            <span><strong>{{ $program->statusCounts[$key] }}</strong> {{ $label }}</span>
                        @endforeach
                    </div>
                    <x-activity-list :activities="$program->activities" />
                    <a class="text-link program-more" href="{{ route('program', $program) }}">Buka proyek <x-icon name="arrow" :size="16" /></a>
                </div>
            </details>
        @empty
            <p class="panel empty">Belum ada proyek yang dapat Anda akses.</p>
        @endforelse
    </div>
</section>
