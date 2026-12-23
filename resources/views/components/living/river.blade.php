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

<section class="progress-river" aria-labelledby="river-title">
    <header class="river-heading">
        <h2 id="river-title">Alur kegiatan</h2>
        <span class="river-state">{{ $after->isActive() ? $after->statusLabel() : $before->statusLabel() }}</span>
    </header>
    <details class="river-details">
        <summary>Lihat tahapan dari persiapan hingga selesai <x-icon name="down" :size="16" /></summary>
        <div class="river-map">
            <svg class="river-course" viewBox="0 0 950 110" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                <path d="M0 49C104 11 183 94 287 49S492 19 553 55 684 87 751 45 863 11 950 48" />
                <path d="M0 49C104 11 183 94 287 49S492 19 553 55 684 87 751 45 863 11 950 48" />
            </svg>
            @foreach($groups as [$label, $items])
                <section class="river-leg" aria-label="{{ $label }}">
                    <h3>{{ $label }}</h3>
                    <ol>
                    @foreach($items as [$name, $done, $locked, $href])
                        @php $state = $done ? 'done' : ($locked ? 'locked' : 'active'); @endphp
                        <li data-river-state="{{ $state }}">
                            <i aria-hidden="true"></i>
                            <div>
                                @if($href && $state === 'active')
                                    <a href="{{ $href }}" class="text-link">{{ $name }}</a>
                                @else
                                    <strong>{{ $name }}</strong>
                                @endif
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
