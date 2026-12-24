@props(['activity'])

@php
    $before = $activity->stage('before');
    $after = $activity->stage('after');
    $before->setRelation('activity', $activity);
    $after->setRelation('activity', $activity);
    $url = fn ($stage, $target) => route('activity', ['activity' => $activity, 'tahap' => $stage->phase]).$target;

    $stations = function ($stage) use ($url) {
        $open = $stage->isActive();
        $approved = $stage->state === 'approved';
        $submitted = $stage->no_documents || ($stage->documents->isNotEmpty()
            && $stage->documents->every(fn ($document) => in_array($document->state, ['pending', 'approved'], true)));
        $checked = $approved || $stage->readyForFinal();
        $programApproved = $approved || in_array($stage->state, ['mel', 'director'], true);
        $melApproved = $approved || $stage->state === 'director';

        $items = [
            ['Pengajuan dokumen', $submitted || $approved, !$open, $url($stage, '#dokumen-heading')],
            ['Pemeriksaan dokumen', $checked, !$open || (!$submitted && !$stage->documents->contains('state', 'pending')), $url($stage, '#dokumen-heading')],
            ['Persetujuan Manager Program', $programApproved, !$open || !$checked, $url($stage, '#alur')],
            ['Persetujuan Manager MEL', $melApproved, !$open || !$programApproved, $url($stage, '#alur')],
        ];
        if ($stage->requires_director) {
            $items[] = ['Pengesahan Direktur Eksekutif', $approved, !$open || !$melApproved, $url($stage, '#alur')];
        }

        return $items;
    };

    $groups = [
        ['Sebelum kegiatan', $stations($before)],
        ['Pelaksanaan', [
            ['Mulai kegiatan', (bool) $activity->started_at, $before->state !== 'approved', '#tindakan-kegiatan'],
            ['Akhiri pelaksanaan', (bool) $activity->ended_at, !$activity->started_at, '#tindakan-kegiatan'],
        ]],
        ['Sesudah kegiatan', [...$stations($after), ['Kegiatan selesai', $after->state === 'approved', $after->state !== 'approved', null]]],
    ];
@endphp

@php
    $activePhase = $activity->ended_at ? 'after' : ($before->state === 'approved' ? 'execution' : 'before');
    $phases = [
        ['before', 'Sebelum Kegiatan', $before->state === 'approved', false, $url($before, '#dokumen-heading')],
        ['execution', 'Pelaksanaan', (bool) $activity->ended_at, $before->state !== 'approved', '#tindakan-kegiatan'],
        ['after', 'Sesudah Kegiatan', $after->state === 'approved', !$after->isActive(), $url($after, '#dokumen-heading')],
    ];
@endphp
<section class="progress-river activity-stepper" aria-labelledby="river-title">
    <header class="river-heading">
        <h2 id="river-title">Alur kegiatan</h2>
        <span class="river-state">{{ $after->isActive() ? $after->statusLabel() : $before->statusLabel() }}</span>
    </header>
    <ol class="phase-track">
        @foreach($phases as [$key, $title, $done, $locked, $href])
            @php $state = $done ? 'done' : ($locked ? 'locked' : ($activePhase === $key ? 'active' : 'ready')); @endphp
            <li data-state="{{ $state }}" @if($state === 'active') aria-current="step" @endif>
                <span class="phase-marker" aria-hidden="true">@if($done)<x-icon name="check" :size="16" />@else{{ $loop->iteration }}@endif</span>
                <div>
                    @if($locked)<strong>{{ $title }}</strong>@else<a class="text-link" href="{{ $href }}">{{ $title }}</a>@endif
                    <small>{{ match($state) { 'done' => 'Selesai', 'locked' => 'Terkunci', 'active' => $key === 'execution' && !$activity->started_at ? 'Siap dimulai' : 'Sedang diproses', default => 'Siap dimulai' } }}</small>
                </div>
            </li>
        @endforeach
    </ol>
    <details class="river-details">
        <summary>Lihat rincian tahapan <x-icon name="down" :size="16" /></summary>
        <div class="river-map">
            @foreach($groups as [$label, $items])
                <section class="river-leg" aria-label="{{ $label }}">
                    <h3>{{ $label }}</h3>
                    <ol>
                    @foreach($items as [$name, $done, $locked, $href])
                        @php $state = $done ? 'done' : ($locked ? 'locked' : 'active'); @endphp
                        <li data-river-state="{{ $state }}">
                            <i aria-hidden="true"></i>
                            <div>
                                @if($href && $state === 'active')<a href="{{ $href }}" class="text-link">{{ $name }}</a>
                                @else<strong>{{ $name }}</strong>@endif
                                <small>{{ match($state) { 'done' => 'Selesai', 'locked' => 'Terkunci', default => 'Dapat ditinjau' } }}</small>
                            </div>
                        </li>
                    @endforeach
                    </ol>
                </section>
            @endforeach
        </div>
    </details>
</section>
