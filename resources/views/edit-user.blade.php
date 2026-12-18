<x-layout :title="$account->exists ? 'Ubah akun' : 'Tambah akun'" section="Pengguna">
    <a class="back-link" href="{{ route('users') }}">← Semua pengguna</a>
    <div class="page-heading"><h1>{{ $account->exists ? 'Ubah akun' : 'Tambah akun' }}</h1></div>
    <form class="panel form-panel form-stack" method="post" action="{{ $account->exists ? route('user.save', $account) : route('user.create') }}">
        @csrf
        <label>Nama<input name="name" value="{{ old('name', $account->name) }}" required maxlength="180"></label>
        <label>Alamat email<input type="email" name="email" value="{{ old('email', $account->email) }}" required></label>
        @if($account->id === auth()->id())
            <input type="hidden" name="role" value="mel"><input type="hidden" name="active" value="1">
            <p class="muted">Manager MEL · Aktif</p>
        @else
            <div class="form-grid">
                <label>Peran<select name="role">
                    @foreach(\App\Enums\Role::cases() as $role)
                        <option value="{{ $role->value }}" @selected(old('role', $account->role?->value ?? 'field') === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select></label>
                <label>Status<select name="active">
                    <option value="1" @selected(old('active', $account->active ?? true))>Aktif</option>
                    <option value="0" @selected(!old('active', $account->active ?? true))>Nonaktif</option>
                </select></label>
            </div>
        @endif
        <label>Kata sandi {{ $account->exists ? '(opsional)' : '' }}<input name="password" type="password" minlength="12" autocomplete="new-password" @required(!$account->exists)></label>
        <label>Konfirmasi kata sandi<input name="password_confirmation" type="password" autocomplete="new-password" @required(!$account->exists)></label>
        <button class="button primary">Simpan akun</button>
    </form>
</x-layout>
