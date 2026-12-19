@props(['stage', 'compact' => false])
<div class="progress-item">
    @unless($compact)
        <div class="progress-title"><strong>{{ $stage->label() }}</strong><span>{{ $stage->progress() }}%</span></div>
    @endunless
    <div class="progress-line">
        <div class="progress-track" role="progressbar" aria-label="{{ $stage->label() }}" aria-valuenow="{{ $stage->progress() }}" aria-valuemin="0" aria-valuemax="100" data-progress-stage="{{ $stage->id }}">
            <span style="--progress: {{ $stage->progress() }}%"></span>
        </div>
        @if($compact)<span class="progress-percent" aria-hidden="true">{{ $stage->progress() }}%</span>@endif
    </div>
    <div class="progress-note">
        @if($stage->documents->isNotEmpty())
            {{ $stage->approvedCount() }} dari {{ $stage->documents->count() }} dokumen disetujui
        @elseif($stage->no_documents)
            Tanpa dokumen wajib
        @else
            Daftar dokumen belum ditetapkan
        @endif
    </div>
    <div class="progress-stage">{{ $stage->statusLabel() }}</div>
</div>
