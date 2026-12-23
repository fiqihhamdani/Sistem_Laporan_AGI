@props(['document', 'formSchema', 'activity', 'version', 'failedUpload', 'uploadLimit', 'fieldTeam'])
@php
    $type = $document->submission_type;
    $draft = $document->drafts->first();
    $data = $failedUpload && is_array(old('form_data')) ? old('form_data') : ($draft?->form_data ?? $version?->form_data ?? []);
@endphp
<form class="inline-form form-stack report-form" method="post" enctype="multipart/form-data" action="{{ route('document.submit', $document) }}">
    @csrf
    <input type="hidden" name="_upload_document" value="{{ $document->id }}">
    <div class="activity-planning-context">
        <strong>{{ $activity->program->name }}</strong>
        <span>{{ $activity->locationLabel(compact: true) ?: 'Lokasi belum ditetapkan' }}</span>
        <span>{{ $activity->scheduleLabel() }}</span>
    </div>
    @if($draft)
        <p class="muted entry-schedule-note">Draf terakhir disimpan {{ $draft->updated_at->translatedFormat('d M Y, H:i') }}.</p>
    @endif
    @if($type === \App\Models\Document::ITINERARY && $fieldTeam->isNotEmpty())
        <p class="muted entry-schedule-note">Tim lapangan · {{ $fieldTeam->pluck('name')->join(', ') }}</p>
    @elseif($type === \App\Models\Document::RESULTS)
        @php $tor = $activity->stage('before')->documents->firstWhere('name', 'ToR')?->versions->first(); @endphp
        @if($tor)
            <a class="text-link" href="{{ route('document.download', $tor) }}"><x-icon name="download" :size="16" /> Lihat ToR untuk menyalin target</a>
        @endif
    @endif
    @if($formSchema['fields'])
        <div class="report-fields">
            @foreach($formSchema['fields'] as $key => $field)
                <x-document-form-field :name="'form_data['.$key.']'" :$field :value="$data[$key] ?? null"
                    :error-field="$failedUpload ? 'form_data.'.$key : null" :required="$field[2]" />
            @endforeach
        </div>
    @endif
    @foreach($formSchema['groups'] as $group => [$label, $columns, $required])
        @php $rows = is_array($data[$group] ?? null) && $data[$group] !== [] ? array_values($data[$group]) : [[]]; @endphp
        <section class="report-group" data-report-group data-next-row="{{ count($rows) }}">
            <h4>{{ $label }} @unless($required)<small class="muted">Opsional</small>@endunless</h4>
            @if($failedUpload)<x-field-error :name="'form_data.'.$group" />@endif
            <div class="form-stack" data-report-rows>
                @foreach($rows as $index => $row)
                    <x-document-form-row :$group :$label :$columns :$index :row="is_array($row) ? $row : []" :show-errors="$failedUpload" />
                @endforeach
            </div>
            <template><x-document-form-row :$group :$label :$columns index="__index__" /></template>
            <button class="button secondary small" type="button" data-report-add hidden><x-icon name="plus" :size="15" /> Tambah baris</button>
        </section>
    @endforeach
    @if($type === \App\Models\Document::REALIZATION)
        <label>Bukti realisasi
            <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required>
            <small class="muted">Satukan beberapa nota dalam satu PDF, atau unggah foto JPG/PNG. Maks. {{ $uploadLimit }} MB. Lampirkan bukti saat mengajukan formulir.</small>
        </label>
        @if($failedUpload)<x-field-error name="file" />@endif
    @endif
    <div class="actions">
        <button class="button primary" type="submit" name="intent" value="submit">Ajukan formulir</button>
        <button class="button secondary" type="submit" name="intent" value="draft" formnovalidate>Simpan draf</button>
    </div>
</form>
