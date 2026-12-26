@props(['document', 'version'])
<section class="document-preview form-stack" aria-label="Pratinjau versi {{ $version->number }}">
    <h3>Pratinjau versi {{ $version->number }}</h3>
    @if($version->form_data !== null)
        <x-document-form-summary :$document :entry="$version" />
    @else
        <iframe loading="lazy" src="{{ route('document.preview', $version) }}" title="Pratinjau {{ $version->filename }}"></iframe>
    @endif
    <a class="text-link" href="{{ route('document.download', $version) }}"><x-icon name="download" :size="16" /> Unduh {{ $version->filename }}</a>
    @foreach($version->attachments as $attachment)
        <figure class="document-preview-attachment">
            @if(in_array(strtolower(pathinfo($attachment->path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'], true))
                <img loading="lazy" src="{{ route('document.preview-attachment', $attachment) }}" alt="{{ $attachment->filename }}">
            @else
                <iframe loading="lazy" src="{{ route('document.preview-attachment', $attachment) }}" title="Pratinjau {{ $attachment->filename }}"></iframe>
            @endif
            <figcaption><a class="text-link" href="{{ route('document.download-attachment', $attachment) }}"><x-icon name="download" :size="16" /> Unduh {{ $attachment->filename }}</a></figcaption>
        </figure>
    @endforeach
</section>
