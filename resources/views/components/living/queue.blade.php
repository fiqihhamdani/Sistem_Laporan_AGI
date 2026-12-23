@props(['queue', 'queueTitle', 'queueOptions' => [], 'queueCounts' => [], 'queueFilter' => 'all', 'scope' => [], 'programs' => [], 'selectedProgram' => null])
@php $isMel = auth()->user()->role === \App\Enums\Role::Mel; @endphp
<section @class(['work-queue', 'mel-queue' => $isMel]) id="tindak-lanjut">
    <div class="section-heading">
        <h2>{{ $queueTitle }}</h2>
        <span class="total-label">{{ $queue->total() }} tindak lanjut</span>
    </div>
    @if($isMel && count($programs) > 1)
        <x-living.program-filter :$programs :$selectedProgram fragment="tindak-lanjut" input-id="review-program"
            label="Program untuk antrean pemeriksaan" :filters="$queueFilter === 'all' ? [] : ['antrean' => $queueFilter]" />
    @endif
    @if($queueOptions !== [])
        <nav class="review-filters" aria-label="Filter antrean">
            @foreach($queueOptions as $filter => $label)
                <a href="{{ route('dashboard', $scope + ($filter === 'all' ? [] : ['antrean' => $filter])) }}#tindak-lanjut"
                    @if($queueFilter === $filter) aria-current="true" @endif>
                    <span>{{ $label }}</span><strong>{{ $queueCounts[$filter] }}</strong>
                </a>
            @endforeach
        </nav>
    @endif
    <div class="table-wrap task-surface">
        <table class="task-table">
            <thead><tr><th scope="col">Tindak lanjut</th><th scope="col">Program &amp; kegiatan</th><th scope="col">Penanggung jawab</th><th scope="col">Tenggat</th><th scope="col">Tindakan</th></tr></thead>
            <tbody>
                @forelse($queue as [$program, $activity, $stage, $title, $owner, $deadline, $document])
                    @php
                        $form = \App\Services\DocumentForms::schema($document?->submission_type);
                        $action = match (true) {
                            !$document && $stage->state === 'director' && auth()->user()->role === \App\Enums\Role::Director => 'Sahkan',
                            auth()->user()->role === \App\Enums\Role::Director => 'Lihat',
                            $document?->state === 'pending' => 'Periksa',
                            $document?->state === 'revision' => 'Revisi',
                            $document?->state === 'missing' => $form ? 'Isi form' : 'Unggah',
                            default => 'Tinjau',
                        };
                        $detailUrl = route('activity', ['activity' => $activity, 'tahap' => $stage->phase])
                            .($document ? '#dokumen-'.$document->id : '#alur');
                        $reviewVersion = $isMel && $document?->state === 'pending' ? $document->latestVersion : null;
                    @endphp
                    <tr>
                        <td data-label="Tindak lanjut">
                            <div class="task-title"><span class="file-icon"><x-icon :name="$document ? 'file' : 'clock'" :size="18" /></span>
                            <span><strong>{{ $title }}</strong>
                                @if($document)
                                    <x-status :state="$document->state" :label="$form && $document->state === 'missing' ? 'Belum Diajukan' : \App\Models\Document::STATUSES[$document->state]" />
                                @else
                                    <small>{{ $stage->label() }}</small>
                                @endif
                            </span></div>
                        </td>
                        <td data-label="Kegiatan"><strong class="row-activity">{{ $activity->name }}</strong><small>{{ $activity->code }} · {{ $program->name }} @if($queueOptions !== [] && $document) · {{ $stage->label() }} @endif</small></td>
                        <td data-label="Penanggung jawab">{{ $owner }}</td>
                        <td data-label="Tenggat">{{ $deadline?->translatedFormat('d M Y') ?? '—' }}</td>
                        <td class="row-link">
                            <a href="{{ $detailUrl }}" class="text-link row-action" aria-label="{{ $action }} {{ $title }} pada {{ $activity->name }}"
                                @if($reviewVersion) data-review-link @endif>{{ $action }} <x-icon name="arrow" :size="15" /></a>
                            @if($reviewVersion)
                                <x-living.review-sheet :$document :version="$reviewVersion" :$activity :$program :$stage :$deadline :$detailUrl />
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">{{ $queueFilter !== 'all' ? 'Tidak ada pekerjaan untuk filter ini.' : 'Tidak ada tindak lanjut untuk peran Anda saat ini.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pager :items="$queue" />
</section>
