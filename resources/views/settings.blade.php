<x-layout title="Pengaturan">
    <x-cinematic.page-heading title="Pengaturan sistem" />
    <form class="panel form-panel form-stack" method="post" action="{{ route('settings.save') }}">
        @csrf
        <label>Batas ukuran unggahan (MB)<input type="number" min="1" max="25" name="upload_limit_mb" value="{{ old('upload_limit_mb', $uploadLimit) }}" required></label>
        <button class="button primary">Simpan pengaturan</button>
    </form>
</x-layout>
