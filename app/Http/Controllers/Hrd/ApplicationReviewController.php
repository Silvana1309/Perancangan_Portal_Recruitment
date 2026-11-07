<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Jobs\AnalyzeApplicationCv;
use App\Mail\ApplicationStatusUpdated;
use App\Models\ApplicationHistory;
use App\Models\JobApplication;
use App\Models\Vacancy;
use App\Services\GeminiCvScreeningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ApplicationReviewController extends Controller
{
    // Keeps one "analyze all" click from tying up the server for too long.
    private const PENDING_ANALYSIS_LIMIT = 20;

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'vacancy_id' => ['nullable', 'integer', Rule::exists('vacancies', 'id')],
            'status' => ['nullable', Rule::in(['new', 'reviewing', 'interview', 'accepted', 'rejected'])],
            'screened' => ['nullable', Rule::in(['yes', 'no'])],
        ]);

        $applications = JobApplication::with('vacancy')
            ->when($filters['q'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('full_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filters['vacancy_id'] ?? null, fn ($query, $vacancyId) => $query->where('vacancy_id', $vacancyId))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when(($filters['screened'] ?? null) === 'yes', fn ($query) => $query->whereNotNull('ai_score'))
            ->when(($filters['screened'] ?? null) === 'no', fn ($query) => $query->whereNull('ai_score'))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $vacancies = Vacancy::orderBy('title')->get(['id', 'title']);
        $statuses = self::statuses();

        return view('hrd.applications.index', compact('applications', 'vacancies', 'filters', 'statuses'));
    }

    public function show(JobApplication $jobApplication): View
    {
        $jobApplication->load(['vacancy', 'histories.actor']);

        return view('hrd.applications.show', [
            'application' => $jobApplication,
            'statuses' => self::statuses(),
        ]);
    }

    public function downloadResume(JobApplication $jobApplication): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($jobApplication->resume_path), 404);

        return Storage::disk('local')->download(
            $jobApplication->resume_path,
            'CV-'.str($jobApplication->full_name)->slug().'.'.pathinfo($jobApplication->resume_path, PATHINFO_EXTENSION),
        );
    }

    public function updateStatus(Request $request, JobApplication $jobApplication): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(self::statuses()))],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['status'] === $jobApplication->status) {
            return back()->with('success', 'Status lamaran tidak berubah.');
        }

        $previousStatus = $jobApplication->status;
        DB::transaction(function () use ($data, $jobApplication, $previousStatus, $request) {
            $jobApplication->update(['status' => $data['status']]);

            ApplicationHistory::create([
                'job_application_id' => $jobApplication->id,
                'user_id' => $request->user()->id,
                'type' => 'status',
                'from_status' => $previousStatus,
                'to_status' => $data['status'],
                'title' => 'Status diperbarui menjadi '.self::statuses()[$data['status']],
                'description' => $data['note'] ?? null,
            ]);
        });

        if (config('mail.default') === 'log') {
            Log::info('Application status updated; candidate email was not sent because MAIL_MAILER is configured as log.', [
                'application_id' => $jobApplication->id,
            ]);

            return back()->with('success', 'Status berhasil diperbarui. Email belum dikirim: atur MAIL_MAILER SMTP agar kandidat menerima notifikasi.');
        }

        try {
            Mail::to($jobApplication->email)->send(new ApplicationStatusUpdated($jobApplication, $data['note'] ?? null));
        } catch (Throwable $exception) {
            Log::error('Application status email could not be sent.', [
                'application_id' => $jobApplication->id,
                'exception' => $exception,
            ]);

            return back()->withErrors([
                'email' => 'Status sudah diperbarui, tetapi notifikasi email gagal dikirim. Periksa konfigurasi email.',
            ]);
        }

        return back()->with('success', 'Status diperbarui dan notifikasi email berhasil dikirim ke kandidat.');
    }

    public function analyze(Request $request, JobApplication $jobApplication, GeminiCvScreeningService $screening): RedirectResponse
    {
        return $this->analyzeApplications($request, collect([$jobApplication]), $screening);
    }

    public function batchAnalyze(Request $request, GeminiCvScreeningService $screening): RedirectResponse
    {
        $validated = $request->validate([
            'application_ids' => ['required', 'array', 'min:1', 'max:5'],
            'application_ids.*' => ['required', 'integer', 'distinct', 'exists:job_applications,id'],
        ]);
        $applications = JobApplication::with('vacancy')->whereIn('id', $validated['application_ids'])->get();

        return $this->analyzeApplications($request, $applications, $screening);
    }

    public function analyzePending(GeminiCvScreeningService $screening): RedirectResponse
    {
        if (! $screening->isConfigured()) {
            return back()->withErrors(['analysis' => 'GEMINI_API_KEY belum dikonfigurasi. Isi API key pada file .env lalu coba lagi.']);
        }

        $pending = JobApplication::whereNull('ai_score')->oldest()->limit(self::PENDING_ANALYSIS_LIMIT)->get();

        if ($pending->isEmpty()) {
            return back()->with('success', 'Semua CV kandidat sudah dianalisis.');
        }

        $pending->each(fn (JobApplication $application) => AnalyzeApplicationCv::dispatchAfterResponse($application));

        return back()->with('success', "{$pending->count()} CV sedang dianalisis Gemini di latar belakang. Muat ulang halaman ini dalam beberapa saat untuk melihat skornya.");
    }

    private function analyzeApplications(Request $request, iterable $applications, GeminiCvScreeningService $screening): RedirectResponse
    {
        $analyzed = 0;

        foreach ($applications as $application) {
            try {
                $screening->analyzeAndStore($application, $request->user()->id);
            } catch (RuntimeException $exception) {
                return back()->withErrors([
                    'analysis' => 'Analisis '.($application->full_name ?? 'kandidat').' gagal: '.$exception->getMessage().($analyzed ? " {$analyzed} kandidat sebelumnya telah selesai dianalisis." : ''),
                ]);
            }

            $analyzed++;
        }

        return back()->with('success', "{$analyzed} CV berhasil dianalisis. Skor dan bukti hanya rekomendasi; HRD tetap memutuskan hasil seleksi.");
    }

    private static function statuses(): array
    {
        return [
            'new' => 'Baru',
            'reviewing' => 'Sedang ditinjau',
            'interview' => 'Wawancara',
            'accepted' => 'Lolos',
            'rejected' => 'Belum lolos',
        ];
    }
}
