<x-layout :title="$document->name">
    <header class="page-head"><div><h1>{{ $document->name }}</h1><p>Versi {{ $version->number }}</p></div></header>
    <p><a class="text-link" href="{{ route('document.download', $version) }}">Unduh salinan formulir</a></p>
    <x-document-form-summary :$document :entry="$version" />
</x-layout>
