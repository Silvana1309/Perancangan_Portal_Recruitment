<?php

namespace App\Support;

use App\Models\JobApplication;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResumeFile
{
    /**
     * Only real PDFs are shown in the browser; checking the file header stops a renamed file
     * (e.g. HTML saved as .pdf) from being rendered on our domain.
     */
    public static function isViewable(JobApplication $application): bool
    {
        if (strtolower(pathinfo($application->file_cv, PATHINFO_EXTENSION)) !== 'pdf') {
            return false;
        }

        $stream = Storage::disk('local')->readStream($application->file_cv);

        if (! $stream) {
            return false;
        }

        $header = fread($stream, 5);
        fclose($stream);

        return $header === '%PDF-';
    }

    public static function response(JobApplication $application, bool $download): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($application->file_cv), 404);

        $name = 'CV-'.str($application->nama_lengkap)->slug().'.'.pathinfo($application->file_cv, PATHINFO_EXTENSION);

        if ($download || ! self::isViewable($application)) {
            return Storage::disk('local')->download($application->file_cv, $name);
        }

        $response = Storage::disk('local')->response($application->file_cv, $name, [
            'Content-Type' => 'application/pdf',
        ], 'inline');

        // The CV page embeds this PDF, so it may be framed by our own pages (SecurityHeaders keeps these).
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'self'");

        return $response;
    }
}
