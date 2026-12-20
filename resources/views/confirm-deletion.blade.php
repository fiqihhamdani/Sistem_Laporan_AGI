<x-layout :$title>
    <a class="back-link" href="{{ $returnUrl }}">← Kembali ke detail</a>
    <div class="page-heading entry-heading">
        <div><h1>{{ $title }}</h1>@if($context)<p class="muted">{{ $context }}</p>@endif</div>
    </div>
    <form class="panel entry-form form-stack deletion-form" method="post" action="{{ $action }}">
        @csrf
        @method('DELETE')
        <h2>{{ $name }}</h2>
        <p id="deletion-impact">{{ $consequence }}</p>
        <label class="checkbox">
            <input type="checkbox" name="confirm_deletion" value="1" required aria-describedby="deletion-impact" @error('confirm_deletion') aria-invalid="true" @enderror>
            Saya memahami bahwa penghapusan ini permanen.
        </label>
        <div class="entry-actions">
            <a class="button secondary" href="{{ $returnUrl }}">Batal</a>
            <button class="button primary" type="submit">{{ $title }}</button>
        </div>
    </form>
</x-layout>
