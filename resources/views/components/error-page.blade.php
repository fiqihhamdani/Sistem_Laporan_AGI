@props(['status', 'title', 'standalone' => false])
@if(!$standalone && auth()->check())
    <x-layout :title="$title">
        <section class="panel report-error" aria-labelledby="error-title">
            <p class="code">{{ $status }}</p><h1 id="error-title">{{ $title }}</h1>
            <a class="button secondary" href="{{ route('dashboard') }}">Kembali ke dasbor</a>
        </section>
    </x-layout>
@else
    <!doctype html>
    <html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} · Akar Global Inisiatif</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="reporting-shell">
        <main class="content">
            <x-brand :linked="false" />
            <section class="panel report-error" aria-labelledby="error-title">
                <p class="code">{{ $status }}</p><h1 id="error-title">{{ $title }}</h1>
                <a class="button primary" href="{{ route('login') }}">Ke halaman masuk</a>
            </section>
        </main>
    </body>
    </html>
@endif
