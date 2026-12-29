@props(['name', 'field', 'value' => null, 'errorField' => null, 'required' => false, 'readonly' => false])
@php
    [$label, $kind] = $field;
    $value = is_scalar($value) ? $value : '';
    $options = \App\Services\DocumentForms::choices($kind);
    $error = $errorField ? $errors->first($errorField) : null;
@endphp
<div class="entry-field">
    <label>
        {{ $label }}
        @if($options)
            <select name="{{ $name }}" @if($required) required @endif @if($error) aria-invalid="true" @endif>
                <option value="">Pilih {{ mb_strtolower($label) }}</option>
                @foreach($options as $key => $option)
                    <option value="{{ $key }}" @selected($value === $key)>{{ $option }}</option>
                @endforeach
            </select>
        @elseif($kind === 'textarea')
            <textarea name="{{ $name }}" rows="3" maxlength="3000" @if($required) required @endif @if($error) aria-invalid="true" @endif>{{ $value }}</textarea>
        @elseif(in_array($kind, ['count', 'money'], true))
            <input type="number" name="{{ $name }}" value="{{ $value }}" min="0" step="1" inputmode="numeric"
                max="{{ $kind === 'count' ? 1000000 : 999999999999 }}" @if($required) required @endif @if($error) aria-invalid="true" @endif>
        @else
            <input type="{{ $kind }}" name="{{ $name }}" value="{{ $value }}" @if($kind === 'text') maxlength="240" @endif
                @if($kind === 'time') lang="id-ID" step="60" @endif @if($readonly) readonly @endif
                @if($required) required @endif @if($error) aria-invalid="true" @endif>
        @endif
    </label>
    @if($error)<small class="field-error">{{ $error }}</small>@endif
</div>
