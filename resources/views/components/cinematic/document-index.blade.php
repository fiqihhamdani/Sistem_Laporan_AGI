@props(['documents'])
<aside class="document-index panel" aria-labelledby="document-index-title" data-document-index>
    <header><h2 id="document-index-title">Daftar dokumen</h2><span class="total-label">{{ $documents->count() }}</span></header>
    @if($documents->isNotEmpty())
        <label class="document-filter" hidden>Status dokumen
            <select data-document-filter>
                <option value="">Semua status</option>
                @foreach(\App\Models\Document::STATUSES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <nav aria-label="Dokumen dalam tahap ini">
            @foreach($documents as $entry)
                <a href="#dokumen-{{ $entry->id }}" data-document-link="{{ $entry->state }}">
                    <x-icon name="file" :size="17" />
                    <span><strong>{{ $entry->name }}</strong><small>{{ \App\Models\Document::STATUSES[$entry->state] }}</small></span>
                </a>
            @endforeach
        </nav>
        <p class="empty" data-document-empty role="status" hidden>Tidak ada dokumen dengan status ini.</p>
    @else
        <p class="empty">Belum ada dokumen pada tahap ini.</p>
    @endif
    <a class="text-link index-approval-link" href="#alur">Persetujuan tahap <x-icon name="arrow" :size="16" /></a>
</aside>
