<?php

namespace App\Jobs;

use App\Models\ApplicationHistory;
use App\Models\JobApplication;
use App\Services\GeminiCvScreeningService;
use Illuminate\Foundation\Bus\Dispatchable;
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

        $application = $this->application->fresh();

        if (! $application || $application->ai_score !== null || ! $screening->isConfigured()) {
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
                'job_application_id' => $application->id,
                'type' => 'screening',
                'title' => 'Analisis AI otomatis gagal',
                'description' => $exception->getMessage().' HRD dapat menjalankan analisis ulang secara manual.',
            ]);
        }
    }
}
