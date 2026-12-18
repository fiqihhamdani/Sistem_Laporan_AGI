@props(['status', 'title'])
@auth
    <x-layout :title="$title">
        <div class="page-heading"><h1>{{ $title }}</h1></div>
        <a class="button secondary" href="{{ route('dashboard') }}">Kembali ke dasbor</a>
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
    <body>
        <main class="content">
            <p class="code">{{ $status }}</p>
            <div class="page-heading"><h1>{{ $title }}</h1></div>
            <a class="button primary" href="{{ route('login') }}">Ke halaman masuk</a>
        </main>
    </body>
    </html>
@endauth
