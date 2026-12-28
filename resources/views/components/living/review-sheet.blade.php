@props(['document', 'version', 'activity', 'program', 'stage', 'deadline', 'detailUrl'])

<template data-review-sheet
    data-title="{{ $document->name }}"
    data-context="{{ $activity->code }} · {{ $activity->name }} · {{ $program->name }} · {{ $stage->label() }}">
    <dl class="sheet-facts">
        <div><dt>Versi</dt><dd>{{ $version->number }}</dd></div>
        <div><dt>Pengirim</dt><dd>{{ $version->submitter_name }}</dd></div>
        <div><dt>Diajukan</dt><dd>{{ $version->created_at?->translatedFormat('d M Y, H:i') ?? '—' }}</dd></div>
        <div><dt>Tenggat</dt><dd>{{ $deadline?->translatedFormat('d M Y') ?? '—' }}</dd></div>
    </dl>
    @if($version->urgency)
        <div class="sheet-urgency">
            <strong>Urgensi {{ $version->urgency->label() }}</strong>
            @if($version->urgency_note)<p>{{ $version->urgency_note }}</p>@endif
        </div>
    @endif
    <x-document-version-preview :$document :$version />
    <form method="post" action="{{ route('document.review', $document) }}" class="form-stack sheet-review-form">
        @csrf
        <input type="hidden" name="version_id" value="{{ $version->id }}">
        <label>Catatan pemeriksaan <textarea name="note" rows="3" maxlength="3000" placeholder="Wajib untuk permintaan revisi"></textarea></label>
        <div class="actions">
            <a class="button secondary" href="{{ $detailUrl }}">Buka detail kegiatan</a>
            <button class="button secondary" type="submit" name="decision" value="return">Minta revisi</button>
            <button class="button primary" type="submit" name="decision" value="approve">Setujui dokumen <x-icon name="check" :size="16" /></button>
        </div>
    </form>
</template>
