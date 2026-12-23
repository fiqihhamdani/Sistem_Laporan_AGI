@props(['group', 'label', 'columns', 'index', 'row' => [], 'showErrors' => false])
<fieldset class="report-row" data-report-row>
    <legend>{{ $label }}</legend>
    <div class="report-fields">
        @foreach($columns as $key => $field)
            <x-document-form-field :name="'form_data['.$group.']['.$index.']['.$key.']'" :$field :value="$row[$key] ?? null"
                :error-field="$showErrors ? 'form_data.'.$group.'.'.$index.'.'.$key : null" />
        @endforeach
    </div>
    <button class="button secondary small" type="button" data-report-remove hidden>Hapus baris</button>
</fieldset>
