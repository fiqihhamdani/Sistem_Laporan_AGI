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
    @if($version->form_data)
        <details class="version-form">
            <summary>Lihat isi formulir</summary>
            <x-document-form-summary :$document :entry="$version" />
        </details>
    @endif
    <section class="sheet-attachments" aria-label="Berkas yang diajukan">
        <h3>Berkas yang diajukan</h3>
        <ul>
            <li><a href="{{ route('document.download', $version) }}"><x-icon name="file" :size="17" /><span>{{ $version->filename }}</span><x-icon name="download" :size="17" /></a></li>
            @foreach($version->attachments as $attachment)
                <li><a href="{{ route('document.download-attachment', $attachment) }}"><x-icon name="file" :size="17" /><span>{{ $attachment->filename }}</span><x-icon name="download" :size="17" /></a></li>
            @endforeach
        </ul>
    </section>
    <form method="post" action="{{ route('document.review', $document) }}" class="form-stack sheet-review-form">
        @csrf
        <input type="hidden" name="version_id" value="{{ $version->id }}">
        <input type="hidden" name="decision" value="approve">
        <label>Catatan pemeriksaan <textarea name="note" rows="3" maxlength="3000" placeholder="Opsional"></textarea></label>
        <div class="actions">
            <a class="button secondary" href="{{ $detailUrl }}">Buka detail kegiatan</a>
            <button class="button primary" type="submit">Setujui dokumen <x-icon name="check" :size="16" /></button>
        </div>
    </form>
</template>
