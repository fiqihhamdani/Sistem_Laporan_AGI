@props(['name'])
@error($name)
    <small class="field-error" id="{{ $name }}-error">{{ $message }}</small>
@enderror
