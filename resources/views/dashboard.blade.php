<x-layout title="Dasbor">
    <section class="welcome" aria-labelledby="dashboard-title">
        <div class="cover-lines" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
        <span class="eyebrow">Monitoring program</span>
        <h1 id="dashboard-title">Dasbor Program</h1>
        <p>{{ auth()->user()->name }} <span aria-hidden="true">·</span> {{ auth()->user()->role->label() }}</p>
    </section>

    <section class="section" id="tindak-lanjut">
        <div class="section-heading">
            <div><h2>Perlu Ditindaklanjuti</h2><p class="muted">Dokumen dan tahap yang masih menunggu tindakan.</p></div>
            <span class="total-label">{{ $queue->total() }} tindak lanjut</span>
        </div>
        <div class="panel table-wrap">
            <table class="task-table">
                <thead><tr><th scope="col">Tindak lanjut</th><th scope="col">Program &amp; kegiatan</th><th scope="col">Penanggung jawab</th><th scope="col">Tenggat</th><th scope="col"><span class="sr-only">Rincian</span></th></tr></thead>
                <tbody>
                    @forelse($queue as [$program, $activity, $stage, $title, $owner, $deadline, $document])
                        <tr>
                            <td data-label="Tindak lanjut">
                                <div class="task-title"><span class="file-icon"><x-icon :name="$document ? 'file' : 'clock'" :size="18" /></span>
                                <span><strong>{{ $title }}</strong><small>{{ $document ? \App\Models\Document::STATUSES[$document->state] : $stage->label() }}</small></span></div>
                            </td>
                            <td data-label="Kegiatan"><strong class="row-activity">{{ $activity->name }}</strong><small>Program {{ $program->code }}</small></td>
                            <td data-label="Penanggung jawab">{{ $owner }}</td>
                            <td data-label="Tenggat">{{ $deadline?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="row-link"><a href="{{ route('activity', ['activity' => $activity, 'tahap' => $stage->phase]) }}{{ $document ? '#dokumen-'.$document->id : '#alur' }}" class="icon-button" aria-label="Buka {{ $title }} pada {{ $activity->name }}"><x-icon name="arrow" :size="18" /></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">Tidak ada tindak lanjut untuk peran Anda saat ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pager :items="$queue" />
    </section>

    <section class="section">
        <div class="section-heading"><div><h2>Ringkasan kegiatan</h2><p class="muted">{{ $programs->count() }} program · {{ array_sum($counts) }} kegiatan</p></div><a class="text-link" href="{{ route('activities') }}">Lihat kegiatan <x-icon name="arrow" :size="16" /></a></div>
        <div class="metrics">
            @foreach(\App\Models\Activity::STATUSES as $key => $label)
                <div class="metric"><span><i class="signal signal-{{ $key }}"></i>{{ $label }}</span><strong>{{ $counts[$key] }}</strong></div>
            @endforeach
        </div>
    </section>

    <section class="section">
        <div class="section-heading"><h2>Progres per program</h2><a class="text-link" href="{{ route('programs') }}">Daftar program <x-icon name="arrow" :size="16" /></a></div>
        @forelse($programs as $program)
            <details class="panel program-panel" @if($loop->first) open @endif>
                <summary>
                    <span class="program-summary"><span class="code">Program {{ $program->code }}</span><strong>{{ $program->name }}</strong></span>
                    <span class="summary-meta">{{ $program->activities->count() }} kegiatan <x-icon name="down" :size="17" /></span>
                </summary>
                <div class="details-body">
                    <div class="program-counts">
                        @foreach(\App\Models\Activity::STATUSES as $key => $label)
                            <span><strong>{{ $program->statusCounts[$key] }}</strong> {{ $label }}</span>
                        @endforeach
                    </div>
                    <x-activity-list :activities="$program->activities" />
                    <a class="text-link program-more" href="{{ route('program', $program) }}">Buka program <x-icon name="arrow" :size="16" /></a>
                </div>
            </details>
        @empty
            <p class="panel empty">Belum ada program yang dapat Anda akses.</p>
        @endforelse
    </section>
</x-layout>
