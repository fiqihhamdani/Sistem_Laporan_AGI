@props(['heads', 'assigned' => null, 'required' => false])

@php
    $current = $assigned?->count() === 1 ? $assigned->first() : null;
    $selected = (array) old('users', [$current?->id]);
    $note = old('note', $current?->pivot->coordination_note);
@endphp

<p class="muted">Koord (Kepala Program) mengatur jadwal dan tim lapangan serta dapat mengajukan dokumen kegiatan di proyek ini.</p>
@if(($assigned?->count() ?? 0) > 1)
    <p class="muted">Koord dari penugasan sebelumnya {{ $assigned->pluck('name')->join(', ') }}. Pilih satu orang saat memperbarui penugasan ini.</p>
@endif
<label>Koord (Kepala Program)
    <select name="users[]" @required($required) @if($errors->has('users') || $errors->has('users.0')) aria-invalid="true" @endif>
        <option value="">{{ $required ? 'Pilih Koord' : 'Belum ditunjuk' }}</option>
        @foreach($heads as $person)
            <option value="{{ $person->id }}" @selected(in_array($person->id, $selected))>{{ $person->name }} · {{ $person->role->label() }}</option>
        @endforeach
    </select>
    <x-field-error name="users" />
    <x-field-error name="users.0" />
</label>
<label>Catatan tugas (opsional)
    <textarea name="note" rows="2" maxlength="500" @error('note') aria-invalid="true" aria-describedby="note-error" @enderror>{{ is_scalar($note) ? $note : '' }}</textarea>
    <x-field-error name="note" />
</label>
