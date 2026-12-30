@props(['name', 'title', 'addLabel', 'items', 'fields'])

@php
    $rows = old($name, $items);
    $rows = is_array($rows) ? array_slice(array_values($rows), 0, 30) : [];
    $rows = $rows ?: [[]];
@endphp

<section {{ $attributes->class('panel entry-form form-stack') }} aria-labelledby="matrix-{{ $name }}-title"
         data-report-group data-next-row="{{ count($rows) }}">
    <h2 id="matrix-{{ $name }}-title">{{ $title }}</h2>
    {{ $slot }}
    <x-field-error :name="$name" />
    <div class="form-stack" data-report-rows>
        @foreach($rows as $index => $row)
            <x-project-matrix.row :group="$name" :fields="$fields" :index="$index" :row="is_array($row) ? $row : []" />
        @endforeach
    </div>
    <template>
        <x-project-matrix.row :group="$name" :fields="$fields" index="__index__" />
    </template>
    <div>
        <button class="button secondary matrix-add-row" type="button" data-report-add hidden>
            <x-icon name="plus" :size="16" /> {{ $addLabel }}
        </button>
    </div>
</section>
