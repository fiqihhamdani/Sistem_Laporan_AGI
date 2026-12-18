<x-layout title="Akun saya">
    <div class="page-heading"><div><h1>Akun saya</h1><p class="muted">{{ auth()->user()->name }} · {{ auth()->user()->email }}</p></div></div>
    <form class="panel form-panel form-stack" method="post" action="{{ route('account.password') }}">
        @csrf
        <h2>Ubah kata sandi</h2>
        <label>Kata sandi sekarang<input name="current_password" type="password" autocomplete="current-password" required></label>
        <label>Kata sandi baru<input name="password" type="password" minlength="12" autocomplete="new-password" required></label>
        <label>Konfirmasi kata sandi baru<input name="password_confirmation" type="password" autocomplete="new-password" required></label>
        <button class="button primary">Simpan kata sandi</button>
    </form>
</x-layout>
