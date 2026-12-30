<x-layout :$title>
    <x-cinematic.page-heading :$title :description="$context" :back="$returnUrl" :back-label="$backLabel ?? 'Kembali ke detail'" />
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
            <button class="button destructive" type="submit">{{ $title }}</button>
        </div>
    </form>
</x-layout>
