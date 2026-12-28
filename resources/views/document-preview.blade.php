<x-layout :title="$document->name">
    <x-cinematic.page-heading :title="$document->name" :description="'Versi '.$version->number">
        <a class="text-link" href="{{ route('document.download', $version) }}">Unduh salinan formulir</a>
    </x-cinematic.page-heading>
    <x-document-form-summary :$document :entry="$version" />
</x-layout>
