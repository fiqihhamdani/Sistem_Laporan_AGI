@props(['programs'])

<section class="section living-tree" id="pohon-program" aria-labelledby="living-tree-title">
    <header class="section-heading">
        <div>
            <h2 id="living-tree-title">Pohon program</h2>
            <p>Buka program untuk menelusuri cabang kegiatan, tahap persetujuan, dan dokumen wajib.</p>
        </div>
    </header>
    <ul class="tree-key" aria-label="Legenda pohon program">
        <li data-kind="root">Akar · Program</li>
        <li data-kind="branch">Cabang · Kegiatan</li>
        <li data-kind="twig">Ranting · Tahap</li>
        <li data-kind="leaf">Daun · Dokumen</li>
        <li data-kind="fruit">Buah · Kegiatan selesai</li>
    </ul>

    @forelse($programs as $program)
        <details class="tree-program" data-tree>
            <summary>
                <span><strong>{{ $program->name }}</strong></span>
                <span>{{ $program->activities->count() }} kegiatan <x-icon name="down" :size="16" /></span>
            </summary>
            <div class="tree-graphic" data-tree-graphic hidden aria-hidden="true"></div>
            <div class="tree-content">
                <a class="text-link" href="{{ route('program', $program) }}" data-tree-root>Buka program <x-icon name="arrow" :size="15" /></a>
                <ul class="tree-list" data-tree-list>
                    @forelse($program->activities as $activity)
                        @php $activityStatus = $activity->status(); @endphp
                        <li data-kind="branch" data-label="{{ $activity->code }} · {{ $activity->name }}" data-note="{{ \App\Models\Activity::STATUSES[$activityStatus] }}">
                            <details>
                                <summary><span>{{ $activity->code }} · {{ $activity->name }}</span><x-status :state="$activityStatus" :label="\App\Models\Activity::STATUSES[$activityStatus]" /></summary>
                                <a class="text-link" href="{{ route('activity', $activity) }}">Buka kegiatan <x-icon name="arrow" :size="15" /></a>
                                <ul>
                                    @foreach($activity->stages->sortBy(fn ($stage) => $stage->phase === 'before' ? 0 : 1) as $stage)
                                        @php $stageUrl = route('activity', ['activity' => $activity, 'tahap' => $stage->phase]); @endphp
                                        <li data-kind="twig" data-label="{{ $stage->label() }}" data-note="{{ $stage->statusLabel() }}">
                                            <details>
                                                <summary><span>{{ $stage->label() }}</span><small>{{ $stage->statusLabel() }}</small></summary>
                                                @if($stage->isActive())
                                                    <a class="text-link" href="{{ $stageUrl }}#alur">Buka tahap <x-icon name="arrow" :size="15" /></a>
                                                @endif
                                                <ul>
                                                    @forelse($stage->documents as $document)
                                                        <li data-kind="leaf" data-label="{{ $document->name }}" data-note="{{ $stage->isActive() ? \App\Models\Document::STATUSES[$document->state] : 'Terkunci' }}">
                                                            @if($stage->isActive())
                                                                <a class="text-link" href="{{ $stageUrl }}#dokumen-{{ $document->id }}">{{ $document->name }}</a>
                                                                <small>{{ \App\Models\Document::STATUSES[$document->state] }}</small>
                                                            @else
                                                                <span>{{ $document->name }}</span><small>Terkunci</small>
                                                            @endif
                                                        </li>
                                                    @empty
                                                        <li>{{ $stage->no_documents ? 'Tanpa dokumen wajib.' : 'Daftar dokumen belum ditetapkan.' }}</li>
                                                    @endforelse
                                                </ul>
                                            </details>
                                        </li>
                                    @endforeach
                                    @if($activityStatus === 'done')
                                        <li data-kind="fruit" data-label="Kegiatan selesai" data-note="Persetujuan akhir selesai">
                                            <a class="text-link" href="{{ route('activity', ['activity' => $activity, 'tahap' => 'after']) }}#alur">Kegiatan selesai</a>
                                        </li>
                                    @endif
                                </ul>
                            </details>
                        </li>
                    @empty
                        <li class="muted">Program ini belum memiliki kegiatan.</li>
                    @endforelse
                </ul>
            </div>
        </details>
    @empty
        <p class="empty">Belum ada program yang dapat ditampilkan.</p>
    @endforelse
</section>
