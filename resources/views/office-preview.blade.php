<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pratinjau dokumen</title>
    <style>
        body { margin: 1rem; color: #202523; background: #fff; font: 1rem/1.55 system-ui, sans-serif; overflow-wrap: anywhere; }
        header { margin-block-end: 1rem; padding: .6rem; background: #edf2ef; }
        p, h2 { margin: 0 0 .7rem; }
        header p { margin: 0; }
        h2 { margin-block-start: 1rem; font-size: 1.05rem; }
        .table { overflow: auto; margin-block-end: 1rem; }
        table { border-collapse: collapse; min-width: 100%; }
        td { border: 1px solid #cfd7d2; padding: .35rem .55rem; vertical-align: top; min-width: 3rem; white-space: pre-wrap; }
    </style>
</head>
<body>
    <header>
        <strong>Pratinjau isi dokumen</strong>
        <p>{{ $format === 'docx' ? 'Teks dan tabel dalam dokumen Word.' : 'Hingga 8 lembar, 150 baris, dan 40 kolom pertama per lembar.' }} Tata letak lengkap tersedia di berkas asli.</p>
    </header>
    @foreach($content as $section)
        @if(isset($section['name']))
            <h2>{{ $section['name'] }}</h2>
            @if($section['rows'] === [])<p>Lembar ini kosong pada bagian yang dipratinjau.</p>@endif
        @endif
        @if(isset($section['text']))
            <p>{{ $section['text'] }}</p>
        @elseif($section['rows'] !== [])
            <div class="table" tabindex="0">
                <table aria-label="{{ $section['name'] ?? 'Tabel dokumen' }}">
                    <tbody>
                        @foreach($section['rows'] as $row)
                            <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endforeach
</body>
</html>
