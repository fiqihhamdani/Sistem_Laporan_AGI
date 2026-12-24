<x-layout title="Akun saya">
    <x-cinematic.page-heading title="Akun saya" />
    <div class="catalog-layout">
        <aside class="panel catalog-filters" aria-labelledby="account-identity">
            <h2 id="account-identity">Identitas akun</h2>
            <dl>
                <div><dt>Nama</dt><dd>{{ auth()->user()->name }}</dd></div>
                <div><dt>Email</dt><dd>{{ auth()->user()->email }}</dd></div>
                <div><dt>Peran</dt><dd>{{ auth()->user()->role->label() }}</dd></div>
            </dl>
        </aside>
    <form class="panel form-panel form-stack" method="post" action="{{ route('account.password') }}">
        @csrf
        <h2>Ubah kata sandi</h2>
        <label>Kata sandi sekarang<input name="current_password" type="password" autocomplete="current-password" required></label>
        <label>Kata sandi baru<input name="password" type="password" minlength="12" autocomplete="new-password" required></label>
        <label>Konfirmasi kata sandi baru<input name="password_confirmation" type="password" autocomplete="new-password" required></label>
        <button class="button primary">Simpan kata sandi</button>
    </form>
    </div>
</x-layout>
