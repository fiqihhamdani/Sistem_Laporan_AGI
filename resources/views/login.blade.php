<!doctype html>
<html lang="id" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <meta name="description" content="Masuk ke Sistem Pelaporan dan Monitoring Akar Global Inisiatif.">
    <title>Masuk · Akar Global Inisiatif</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <div class="login-shell">
        <section class="login-cover" aria-label="Identitas Akar Global Inisiatif">
            @php $officialPhoto = is_file(public_path('brand/dokumentasi-akar.jpg')); @endphp
            <img class="login-cover-photo" src="{{ asset($officialPhoto ? 'brand/dokumentasi-akar.jpg' : 'brand/lanskap-agi.webp') }}"
                alt="" fetchpriority="high" decoding="async">
            <div class="forest-scene" data-forest @if($officialPhoto) data-official-photo @endif aria-hidden="true"></div>
            <div class="forest-shade" aria-hidden="true"></div>
            <x-brand :linked="false" />
            <div class="login-landscape-copy">
                <p class="login-product"><span>Pelaporan dan</span> <span>Monitoring Program</span></p>
                <button class="landscape-control" type="button" data-forest-control hidden>Jeda lanskap</button>
            </div>
        </section>
        <main class="login-main">
            <h1>Masuk ke ruang kerja</h1>
            <p class="muted">Gunakan akun yang diberikan oleh Manager MEL.</p>
            <x-messages />
            <form method="post" action="{{ route('login.submit') }}" class="form-stack">
                @csrf
                <label>Alamat email<input name="email" type="email" autocomplete="username" value="{{ old('email') }}" @error('email') aria-invalid="true" aria-describedby="login-email-error" @enderror required>
                    @error('email')<small class="login-field-error" id="login-email-error">{{ $message }}</small>@enderror</label>
                <label>Kata sandi<input name="password" type="password" autocomplete="current-password" required></label>
                <button class="button primary" type="submit">Masuk <x-icon name="arrow" :size="17" /></button>
            </form>
        </main>
    </div>
</body>
</html>
