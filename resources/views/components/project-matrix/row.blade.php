@props(['group', 'fields', 'index', 'row' => []])

<div class="report-row" data-report-row>
    @if($index !== '__index__')
        <x-field-error :name="$group.'.'.$index" />
    @endif
    <div class="report-fields">
        @foreach($fields as $key => $field)
            @php
                $name = "{$group}[{$index}][{$key}]";
                $error = "{$group}.{$index}.{$key}";
                $value = is_scalar($row[$key] ?? null) ? (string) $row[$key] : '';
            @endphp
            <label>
                {{ $field['label'] }}
                @if(isset($field['options']))
                    <select name="{{ $name }}" @error($error) aria-invalid="true" aria-describedby="{{ $error }}-error" @enderror>
                        <option value="">Pilih {{ strtolower($field['label']) }}</option>
                        @foreach($field['options'] as $option => $label)
                            <option value="{{ $option }}" @selected($value === (string) $option)
                                @disabled($value !== (string) $option && in_array($option, $field['unavailable'] ?? [], true))>{{ $label }}</option>
                        @endforeach
                    </select>
                @elseif(($field['type'] ?? '') === 'textarea')
                    <textarea name="{{ $name }}" rows="2" maxlength="{{ $field['max'] }}" @error($error) aria-invalid="true" aria-describedby="{{ $error }}-error" @enderror>{{ $value }}</textarea>
                @else
                    <input name="{{ $name }}" type="{{ $field['type'] ?? 'text' }}" value="{{ $value }}"
                        @isset($field['max']) maxlength="{{ $field['max'] }}" @endisset
                        @error($error) aria-invalid="true" aria-describedby="{{ $error }}-error" @enderror>
                @endif
                <x-field-error :name="$error" />
            </label>
        @endforeach
    </div>
    <button class="button secondary" type="button" data-report-remove hidden>Hapus baris</button>
</div>
