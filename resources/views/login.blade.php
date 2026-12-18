<!doctype html>
<html lang="id" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <title>Masuk · Akar Global Inisiatif</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <aside class="login-cover">
        @if(is_file(public_path('brand/dokumentasi-akar.jpg')))
            <img class="login-cover-photo" src="{{ asset('brand/dokumentasi-akar.jpg') }}" alt="">
        @endif
        <div class="cover-lines" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
        <div class="login-cover-content">
            <span class="eyebrow">Akar Global Inisiatif</span>
            <h1>Sistem Pelaporan<br> &amp; Monitoring<span>.</span></h1>
            <span class="cover-rule"></span>
            <p>Program, kegiatan, dan dokumen dalam satu ruang kerja.</p>
        </div>
    </aside>
    <main class="login-main">
        <x-brand />
        <div class="login-form">
            <h2>Masuk ke ruang kerja</h2>
            <p class="muted">Gunakan akun yang diberikan oleh Manager MEL.</p>
            <x-messages />
            <form method="post" action="{{ route('login.submit') }}" class="form-stack">
                @csrf
                <label>Alamat email<input name="email" type="email" autocomplete="username" value="{{ old('email') }}" required></label>
                <label>Kata sandi<input name="password" type="password" autocomplete="current-password" required></label>
                <button class="button primary" type="submit">Masuk <x-icon name="arrow" :size="18" /></button>
            </form>
        </div>
        <small class="muted">Akar Global Inisiatif</small>
    </main>
</body>
</html>
