<x-layout title="Dasbor">
    <header class="dashboard-heading">
        <h1>Dasbor Program</h1>
        <p>{{ $programs->count() }} program <span aria-hidden="true">·</span> {{ array_sum($counts) }} kegiatan</p>
    </header>

    <section class="section" id="tindak-lanjut">
        <div class="section-heading">
            <h2>Perlu Ditindaklanjuti</h2>
            <span class="total-label">{{ $queue->total() }} tindak lanjut</span>
        </div>
        <div class="table-wrap task-surface">
            <table class="task-table">
                <thead><tr><th scope="col">Tindak lanjut</th><th scope="col">Program &amp; kegiatan</th><th scope="col">Penanggung jawab</th><th scope="col">Tenggat</th><th scope="col">Tindakan</th></tr></thead>
                <tbody>
                    @forelse($queue as [$program, $activity, $stage, $title, $owner, $deadline, $document])
                        @php
                            $action = match (true) {
                                auth()->user()->role === \App\Enums\Role::Director => 'Lihat',
                                $document?->state === 'pending' => 'Periksa',
                                $document?->state === 'revision' => 'Revisi',
                                $document?->state === 'missing' => 'Unggah',
                                default => 'Tinjau',
                            };
                        @endphp
                        <tr>
                            <td data-label="Tindak lanjut">
                                <div class="task-title"><span class="file-icon"><x-icon :name="$document ? 'file' : 'clock'" :size="18" /></span>
                                <span><strong>{{ $title }}</strong>
                                    @if($document)
                                        <x-status :state="$document->state" :label="\App\Models\Document::STATUSES[$document->state]" />
                                    @else
                                        <small>{{ $stage->label() }}</small>
                                    @endif
                                </span></div>
                            </td>
                            <td data-label="Kegiatan"><strong class="row-activity">{{ $activity->name }}</strong><small>Program {{ $program->code }}</small></td>
                            <td data-label="Penanggung jawab">{{ $owner }}</td>
                            <td data-label="Tenggat">{{ $deadline?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="row-link"><a href="{{ route('activity', ['activity' => $activity, 'tahap' => $stage->phase]) }}{{ $document ? '#dokumen-'.$document->id : '#alur' }}" class="text-link row-action" aria-label="{{ $action }} {{ $title }} pada {{ $activity->name }}">{{ $action }} <x-icon name="arrow" :size="15" /></a></td>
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
        <div class="section-heading"><h2>Ringkasan kegiatan</h2><a class="text-link" href="{{ route('activities') }}">Lihat kegiatan <x-icon name="arrow" :size="16" /></a></div>
        <dl class="metrics">
            @foreach(\App\Models\Activity::STATUSES as $key => $label)
                <div class="metric"><dt><i class="signal signal-{{ $key }}" aria-hidden="true"></i>{{ $label }}</dt><dd>{{ $counts[$key] }}</dd></div>
            @endforeach
        </dl>
    </section>

    @if($visualization !== null)
        <x-monitoring-charts :$visualization :$programs />
    @endif

    <section class="section">
        <div class="section-heading"><h2>Progres per program</h2><a class="text-link" href="{{ route('programs') }}">Daftar program <x-icon name="arrow" :size="16" /></a></div>
        <div class="program-ledger">
        @forelse($programs as $program)
            <details class="program-panel" @if($loop->first) open @endif>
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
        </div>
    </section>
</x-layout>
