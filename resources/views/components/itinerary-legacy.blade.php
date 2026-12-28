@props(['data'])
@php $legacy = \App\Services\DocumentForms::legacyItinerary($data); @endphp
@if($legacy !== [])
    <details class="version-form">
        <summary>Catatan Itinerary lama</summary>
        <dl class="itinerary-legacy">
            @foreach($legacy as $label => $value)
                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
            @endforeach
        </dl>
    </details>
@endif
