@props(['title', 'section' => $title])
<!doctype html>
<html lang="id" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Pelaporan kegiatan dan pemantauan program Akar Global Inisiatif.">
    <title>{{ $title }} · Akar Global Inisiatif</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="reporting-shell">
    <a class="skip" href="#konten">Lewati ke konten</a>
    <x-cinematic.navigation :$section />
    <main id="konten" class="content" tabindex="-1">
        <x-messages />
        {{ $slot }}
    </main>
    <footer class="reporting-footer">Akar Global Inisiatif</footer>
</body>
</html>
