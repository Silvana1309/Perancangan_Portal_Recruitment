<?php

namespace App\Jobs;

use App\Models\ApplicationHistory;
use App\Models\JobApplication;
use App\Services\GeminiCvScreeningService;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Automatic CV screening. Dispatched after the response is sent, so it runs
 * without a queue worker and never delays the applicant or HRD page.
 */
class AnalyzeApplicationCv
{
    use Dispatchable;

    public function __construct(public JobApplication $application) {}

    public function handle(GeminiCvScreeningService $screening): void
    {
        // Each CV gets its own time budget when several are analyzed in one request.
        set_time_limit(150);

        // The analysis can be started from two places (after the response, or by the status page); the lock makes
        // sure one CV is never sent to Gemini twice at the same time.
        Cache::lock('analyze-cv:'.$this->application->id, 180)->get(fn () => $this->analyze($screening));
    }

    private function analyze(GeminiCvScreeningService $screening): void
    {
        $application = $this->application->fresh();

        if (! $application || $application->skor_ai !== null || ! $screening->isConfigured()) {
            return;
        }

        try {
            $screening->analyzeAndStore($application);
        } catch (Throwable $exception) {
            Log::warning('Automatic CV analysis failed.', [
                'application_id' => $application->id,
                'exception' => $exception,
            ]);

            ApplicationHistory::create([
                'id_lamaran' => $application->id,
                'jenis' => 'screening',
                'judul' => 'Analisis AI otomatis gagal',
                'keterangan' => $exception->getMessage().' HRD dapat menjalankan analisis ulang secara manual.',
            ]);
        }
    }
}
