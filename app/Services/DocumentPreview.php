<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;

class DocumentPreview
{
    public function open(string $path)
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);
        $source = $disk->path($path);
        $type = $disk->mimeType($path);
        $headers = [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "frame-ancestors 'self'",
        ];

        if (in_array($type, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            return response()->file($source, $headers + ['Content-Type' => $type, 'Content-Disposition' => 'inline']);
        }

        if (in_array(pathinfo($path, PATHINFO_EXTENSION), ['docx', 'xlsx'], true)) {
            $pdf = $this->convertOffice($source);
            if ($pdf !== null) {
                return response()->file($pdf, $headers + ['Content-Type' => 'application/pdf'])
                    ->setContentDisposition('inline', 'Pratinjau.pdf')
                    ->deleteFileAfterSend(true);
            }
        }

        return response('Pratinjau tidak tersedia. Gunakan tautan Unduh untuk membuka berkas.', 422, $headers + [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    private function convertOffice(string $source): ?string
    {
        $binary = config('filesystems.office_preview_binary');
        if (! is_string($binary) || ! is_file($binary) || ! is_executable($binary)) {
            return null;
        }

        $directory = sys_get_temp_dir().'/agi-preview-'.Str::uuid();
        $temporaryPdf = null;
        try {
            File::makeDirectory($directory, 0700);
            $profile = str_replace('\\', '/', $directory.'/profile');
            $profileUri = 'file://'.(str_starts_with($profile, '/') ? '' : '/')
                .implode('/', array_map(fn ($part) => str_ends_with($part, ':') ? $part : rawurlencode($part), explode('/', $profile)));
            $process = new Process([
                $binary, '-env:UserInstallation='.$profileUri, '--headless', '--norestore',
                '--convert-to', 'pdf', '--outdir', $directory, $source,
            ], $directory, timeout: 20);
            $process->disableOutput();
            $process->run();

            $converted = $directory.'/'.pathinfo($source, PATHINFO_FILENAME).'.pdf';
            if (! $process->isSuccessful() || ! is_file($converted) || mime_content_type($converted) !== 'application/pdf') {
                return null;
            }

            $temporaryPdf = tempnam(sys_get_temp_dir(), 'agi-pdf-') ?: null;
            if ($temporaryPdf !== null && copy($converted, $temporaryPdf)) {
                return $temporaryPdf;
            }
        } catch (Throwable $exception) {
            report($exception);
        } finally {
            File::deleteDirectory($directory);
        }

        if ($temporaryPdf !== null) {
            File::delete($temporaryPdf);
        }

        return null;
    }
}
