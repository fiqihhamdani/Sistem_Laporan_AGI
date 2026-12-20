@props(['visualization', 'programs'])
@php
    $displayPrograms = $visualization['programs'];
    $statusLabels = \App\Models\Activity::STATUSES;
    $approvalLabels = \App\Services\MonitoringProgress::APPROVAL_LABELS;
    $activityMax = max(1, (int) $displayPrograms->max(fn ($program) => $program->activities->count()));
    $scope = $visualization['selected'] ? ['program' => $visualization['selected']->id] : [];
    $colors = ['held' => '#a2474a', 'ready' => '#8e723d', 'running' => '#457f6a', 'reporting' => '#4c6c83', 'done' => '#52764c'];
    $statusChart = [
        'labels' => $displayPrograms->pluck('code')->values(),
        'stacked' => true,
        'series' => collect($statusLabels)->map(fn ($label, $key) => [
            'label' => $label,
            'entries' => $displayPrograms->map(fn ($program) => [
                'count' => $program->statusCounts[$key],
                'color' => $colors[$key],
                'url' => route('activities', ['program' => $program->id, 'status' => $key]),
            ])->values(),
        ])->values(),
    ];
    $approvalTotal = array_sum($visualization['approvals']);
@endphp
<section class="section monitoring" id="visualisasi" aria-labelledby="monitoring-title">
    <header class="section-heading monitoring-heading">
        <div>
            <h2 id="monitoring-title">Visualisasi progres</h2>
            <p>{{ $visualization['selected'] ? 'Program '.$visualization['selected']->code : 'Semua program yang dapat Anda akses' }}</p>
        </div>
        @if($programs->count() > 1)
            <form class="monitoring-filter" method="get" action="{{ route('dashboard') }}#visualisasi">
                <label for="monitoring-program" class="sr-only">Program untuk visualisasi progres</label>
                <select name="program" id="monitoring-program">
                    <option value="">Semua program</option>
                    @foreach($programs as $program)
                        <option value="{{ $program->id }}" @selected($visualization['selected']?->is($program))>Program {{ $program->code }} · {{ $program->name }}</option>
                    @endforeach
                </select>
                <button class="button secondary" type="submit">Terapkan</button>
            </form>
        @endif
    </header>

    @if($displayPrograms->isEmpty())
        <p class="empty">Belum ada program yang dapat ditampilkan.</p>
    @else
        <div class="monitoring-comparison">
            <figure class="monitoring-status" aria-labelledby="monitoring-status-title">
                <figcaption>
                    <h3 id="monitoring-status-title">Status kegiatan per program</h3>
                    <p>Pilih status untuk melihat daftar kegiatan terkait.</p>
                </figcaption>
                @if($displayPrograms->sum(fn ($program) => $program->activities->count()))
                    <div data-monitor-chart hidden aria-hidden="true">
                        <script type="application/json">{!! \Illuminate\Support\Js::encode($statusChart) !!}</script>
                        <div data-chart-surface></div>
                    </div>
                @else
                    <p class="chart-empty">Belum ada kegiatan dalam cakupan ini.</p>
                @endif
                <ul class="monitoring-legend" aria-label="Legenda status kegiatan">
                    @foreach($statusLabels as $key => $label)
                        <li><i style="--legend-color: {{ $colors[$key] }}" aria-hidden="true"></i>{{ $label }}</li>
                    @endforeach
                </ul>
                <details class="monitoring-disclosure">
                    <summary>Lihat jumlah dan rincian program <x-icon name="down" :size="15" /></summary>
                    <ul class="monitoring-programs" role="list">
                        @foreach($displayPrograms as $program)
                            <li class="monitoring-program">
                                <div class="chart-label">
                                    <a class="text-link" href="{{ route('program', $program) }}"><span>Program {{ $program->code }} · {{ $program->name }}</span><x-icon name="arrow" :size="15" /></a>
                                    <strong>{{ $program->activities->count() }} kegiatan</strong>
                                </div>
                                @if($program->activities->isNotEmpty())
                                    <div class="composition-chart" aria-hidden="true">
                                        @foreach($statusLabels as $key => $label)
                                            @if($program->statusCounts[$key] > 0)
                                                <span class="signal-{{ $key }}" style="--segment: {{ 100 * $program->statusCounts[$key] / $activityMax }}%"></span>
                                            @endif
                                        @endforeach
                                    </div>
                                    <ul class="chart-breakdown" role="list">
                                        @foreach($statusLabels as $key => $label)
                                            @if($program->statusCounts[$key] > 0)
                                                <li><i class="signal signal-{{ $key }}" aria-hidden="true"></i><a href="{{ route('activities', ['program' => $program->id, 'status' => $key]) }}"><b>{{ $program->statusCounts[$key] }}</b> {{ $label }}</a></li>
                                            @endif
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </details>
                <footer><a class="text-link" href="#progres-kegiatan">Progres setiap kegiatan <x-icon name="arrow" :size="15" /></a></footer>
            </figure>

            <figure class="monitoring-documents" aria-labelledby="monitoring-documents-title">
                <figcaption>
                    <h3 id="monitoring-documents-title">Kelengkapan dokumen</h3>
                    <p>Dokumen disetujui dibandingkan seluruh dokumen wajib, termasuk tahap yang belum dibuka.</p>
                </figcaption>
                <dl>
                    @foreach(['before' => 'Sebelum kegiatan', 'after' => 'Sesudah kegiatan'] as $key => $label)
                        @php
                            ['approved' => $approved, 'total' => $total] = $visualization['documents'][$key];
                            $percent = $total ? (int) round($approved * 100 / $total) : null;
                        @endphp
                        <div>
                            <dt>{{ $label }}</dt>
                            <dd>
                                @if($percent !== null)
                                    <div class="chart-label"><span>{{ $approved }} dari {{ $total }} dokumen disetujui</span><strong>{{ $percent }}%</strong></div>
                                    <span class="chart-track phase-{{ $key }}" aria-hidden="true"><i style="--segment: {{ $percent }}%"></i></span>
                                    @if($approved < $total)
                                        <a class="text-link" href="{{ route('activities', $scope + ['dokumen' => $key]) }}">Lihat kegiatan dengan dokumen tertunda <x-icon name="arrow" :size="15" /></a>
                                    @endif
                                @else
                                    <p class="muted">Tidak ada dokumen wajib.</p>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </figure>
        </div>

        <figure class="monitoring-approvals" aria-labelledby="monitoring-approvals-title">
            <figcaption>
                <h3 id="monitoring-approvals-title">Posisi persetujuan</h3>
                <p>{{ $approvalTotal }} tahap yang sudah dibuka</p>
            </figcaption>
            @if($approvalTotal === 0)
                <p class="chart-empty">Belum ada tahap yang dibuka.</p>
            @else
                <dl class="approval-bars">
                    @foreach($approvalLabels as $key => $label)
                        @php $count = $visualization['approvals'][$key]; @endphp
                        <div>
                            <dt>{{ $label }}</dt>
                            <dd>
                                <span class="chart-track approval-{{ $key }}" aria-hidden="true"><i style="--segment: {{ 100 * $count / $approvalTotal }}%"></i></span>
                                <strong>{{ $count }} tahap</strong>
                            </dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </figure>
    @endif
</section>
