@props(['programs', 'selectedProgram', 'fragment', 'inputId', 'label', 'filters' => []])

<form class="monitoring-filter" method="get" action="{{ route('dashboard') }}#{{ $fragment }}">
    @foreach($filters as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <label for="{{ $inputId }}" class="sr-only">{{ $label }}</label>
    <select name="program" id="{{ $inputId }}">
        <option value="">Semua program</option>
        @foreach($programs as $program)
            <option value="{{ $program->id }}" @selected($selectedProgram?->is($program))>{{ $program->code }} · {{ $program->name }}</option>
        @endforeach
    </select>
    <button class="button secondary" type="submit">Terapkan</button>
</form>
