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
            @if(is_file(public_path('brand/dokumentasi-akar.jpg')))
                <img class="login-cover-photo" src="{{ asset('brand/dokumentasi-akar.jpg') }}" alt="">
            @else
                <div class="login-contours" aria-hidden="true">
                    @for($line = 0; $line < 9; $line++)
                        <span style="--line-index: {{ $line }}"></span>
                    @endfor
                </div>
            @endif
            <x-brand :linked="false" />
            <p class="login-product"><span>Pelaporan &amp;</span> <span>Monitoring</span></p>
        </section>
        <main class="login-main">
            <h1>Masuk ke ruang kerja</h1>
            <p class="muted">Gunakan akun yang diberikan oleh Manager MEL.</p>
            <x-messages />
            <form method="post" action="{{ route('login.submit') }}" class="form-stack">
                @csrf
                <label>Alamat email<input name="email" type="email" autocomplete="username" value="{{ old('email') }}" required></label>
                <label>Kata sandi<input name="password" type="password" autocomplete="current-password" required></label>
                <button class="button primary" type="submit">Masuk <x-icon name="arrow" :size="17" /></button>
            </form>
        </main>
    </div>
</body>
</html>
