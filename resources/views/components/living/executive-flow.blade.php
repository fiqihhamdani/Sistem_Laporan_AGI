@props(['statuses', 'counts', 'programs', 'scope'])
@php
    $initial = array_key_first(array_filter($counts)) ?? array_key_first($statuses);
    $definitions = [
        'held' => 'Tahap Sebelum Kegiatan belum disetujui.',
        'ready' => 'Persiapan disetujui. Pelaksanaan belum dimulai.',
        'running' => 'Pelaksanaan sudah dimulai dan masih berjalan.',
        'reporting' => 'Pelaksanaan berakhir. Tahap Sesudah Kegiatan masih terbuka.',
        'done' => 'Tahap Sesudah Kegiatan sudah disetujui.',
    ];
@endphp

<section class="atlas-pipeline" id="alur-pelaporan" aria-labelledby="atlas-pipeline-title" data-atlas-flow>
    <header class="atlas-section-head">
        <h2 id="atlas-pipeline-title">Alur pelaporan</h2>
        <a class="atlas-text-link" href="{{ route('activities', $scope) }}">Semua kegiatan <x-icon name="arrow" :size="16" /></a>
    </header>

    <ol class="atlas-states" data-flow-links>
        @foreach($statuses as $status => $label)
            <li class="atlas-state-{{ $status }}">
                <a class="atlas-flow-stop" href="{{ route('activities', $scope + ['status' => $status]) }}"><i aria-hidden="true"></i><span>{{ $label }}</span><strong>{{ $counts[$status] }}</strong></a>
            </li>
        @endforeach
    </ol>

    <div class="atlas-states" role="tablist" aria-label="Status kegiatan" data-flow-tabs hidden>
        @foreach($statuses as $status => $label)
            <button @class(['atlas-flow-stop', 'atlas-state-'.$status])
                id="flow-tab-{{ $status }}" type="button" role="tab" aria-controls="flow-panel-{{ $status }}"
                aria-selected="{{ $status === $initial ? 'true' : 'false' }}" tabindex="{{ $status === $initial ? 0 : -1 }}">
                <i aria-hidden="true"></i><span>{{ $label }}</span><strong>{{ $counts[$status] }}</strong>
            </button>
        @endforeach
    </div>

    @foreach($statuses as $status => $label)
        @php
            $affectedPrograms = $programs->filter(fn ($program) => $program->statusCounts[$status] > 0)
                ->sortByDesc(fn ($program) => $program->statusCounts[$status]);
        @endphp
        <div @class(['atlas-flow-panel', 'atlas-state-'.$status]) id="flow-panel-{{ $status }}" data-flow-panel @if($status !== $initial) hidden @endif>
            <div class="atlas-flow-condition">
                <h3>{{ $label }}</h3>
                <p>{{ $definitions[$status] }}</p>
            </div>
            @if($affectedPrograms->isNotEmpty())
                <ul class="atlas-flow-programs" aria-label="Program pada status ini">
                    @foreach($affectedPrograms->take(2) as $program)
                        <li>
                            <a href="{{ route('activities', ['program' => $program->id, 'status' => $status]) }}">
                                <strong>{{ $program->statusCounts[$status] }}</strong><span>{{ $program->name }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="atlas-flow-empty">Tidak ada kegiatan pada status ini.</p>
            @endif
            <a class="atlas-flow-detail" href="{{ route('activities', $scope + ['status' => $status]) }}">Buka daftar <x-icon name="arrow" :size="16" /></a>
        </div>
    @endforeach
</section>
