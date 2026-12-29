@props(['document', 'formSchema', 'activity', 'version', 'failedUpload', 'uploadLimit', 'fieldTeam'])
@php
    $type = $document->submission_type;
    $draft = $document->drafts->first();
    $saved = $draft?->form_data ?? $version?->form_data ?? [];
    $data = $failedUpload && is_array(old('form_data')) ? old('form_data') : $saved;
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
    @if($type === \App\Models\Document::ITINERARY)
        <x-itinerary-legacy :data="$saved" />
    @elseif($type === \App\Models\Document::RESULTS)
        @php $tor = $activity->stage('before')->documents->firstWhere('name', 'ToR')?->versions->first(); @endphp
        @if($tor)
            <a class="text-link" href="{{ route('document.download', $tor) }}"><x-icon name="download" :size="16" /> Lihat ToR untuk menyalin target</a>
        @endif
    @endif
    @if($formSchema['fields'])
        <div class="report-fields">
            @foreach($formSchema['fields'] as $key => $field)
                @if($key === 'members')
                    @php
                        $members = \App\Services\DocumentForms::itineraryMembers($activity);
                        $selected = collect($failedUpload ? (array) ($data['members'] ?? []) : array_column($saved['members'] ?? [], 'id'))
                            ->filter(fn ($id) => is_scalar($id))->map(fn ($id) => (string) $id);
                        $removed = collect($saved['members'] ?? [])->whereNotIn('id', $members->pluck('id'))->pluck('name');
                    @endphp
                    <fieldset class="entry-field itinerary-members">
                        <legend>Anggota tim</legend>
                        @if($members->isNotEmpty())
                            <details @if($failedUpload && ($errors->has('form_data.members') || $errors->has('form_data.members.*'))) open @endif>
                                <summary>Pilih anggota tim <x-icon name="down" :size="16" /></summary>
                                @foreach($members as $member)
                                    <label class="checkbox">
                                        <input type="checkbox" name="form_data[members][]" value="{{ $member->id }}" @checked($selected->containsStrict((string) $member->id))>
                                        {{ $member->name }}
                                    </label>
                                @endforeach
                            </details>
                        @endif
                        @if($fieldTeam->isEmpty())
                            <p class="muted">Tim lapangan belum ditentukan.</p>
                            @can('plan', $activity)
                                <a class="text-link" href="{{ route('activity.team', $activity) }}">Atur tim lapangan</a>
                            @endcan
                        @endif
                        @if($removed->isNotEmpty())
                            <small class="muted">Anggota dari isian sebelumnya yang tidak lagi tersedia · {{ $removed->join(', ') }}</small>
                        @endif
                        @if($failedUpload)
                            <x-field-error name="form_data.members" />
                            <x-field-error name="form_data.members.*" />
                        @endif
                    </fieldset>
                @else
                    @php $projectDonor = $key === 'donor' ? $activity->program->donor?->name : null; @endphp
                    <x-document-form-field :name="'form_data['.$key.']'" :$field :value="$projectDonor ?? $data[$key] ?? null"
                        :readonly="$projectDonor !== null" :error-field="$failedUpload ? 'form_data.'.$key : null" :required="$field[2]" />
                @endif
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
