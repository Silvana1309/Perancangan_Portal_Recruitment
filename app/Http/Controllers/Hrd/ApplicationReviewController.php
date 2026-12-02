<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Jobs\AnalyzeApplicationCv;
use App\Mail\ApplicationStatusUpdated;
use App\Models\ApplicationHistory;
use App\Models\JobApplication;
use App\Models\Vacancy;
use App\Services\GeminiCvScreeningService;
use App\Support\ApplicationStatus;
use App\Support\ResumeFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ApplicationReviewController extends Controller
{
    // Keeps one "analyze all" click from tying up the server for too long.
    private const PENDING_ANALYSIS_LIMIT = 20;

    // Each email is sent while HRD waits, so keep one bulk change short.
    private const BULK_STATUS_LIMIT = 20;

    private const SORTS = [
        'terbaru' => 'Lamaran terbaru',
        'skor-tertinggi' => 'Skor tertinggi',
        'skor-terendah' => 'Skor terendah',
    ];

    public function index(Request $request): View|Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'vacancy_id' => ['nullable', 'integer', Rule::exists('lowongan', 'id')],
            'status' => ['nullable', Rule::in(['new', 'reviewing', 'interview', 'accepted', 'rejected'])],
            'screened' => ['nullable', Rule::in(['yes', 'no'])],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
        ]);
        $sort = $filters['sort'] ?? 'terbaru';

        $applications = JobApplication::with('vacancy')
            ->when($filters['q'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filters['vacancy_id'] ?? null, fn ($query, $vacancyId) => $query->where('id_lowongan', $vacancyId))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when(($filters['screened'] ?? null) === 'yes', fn ($query) => $query->whereNotNull('skor_ai'))
            ->when(($filters['screened'] ?? null) === 'no', fn ($query) => $query->whereNull('skor_ai'))
            // CVs that are not analyzed yet always go last when sorting by score.
            ->when($sort !== 'terbaru', fn ($query) => $query->orderByRaw('skor_ai IS NULL')->orderBy('skor_ai', $sort === 'skor-tertinggi' ? 'desc' : 'asc'))
            ->latest()
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $vacancies = Vacancy::orderBy('judul')->get(['id', 'judul']);
        $statuses = self::statuses();
        $sorts = self::SORTS;
        $bulkStatuses = array_intersect_key($statuses, array_flip(ApplicationStatus::BULK));
        $bulkLimit = self::BULK_STATUS_LIMIT;
        $emailEnabled = self::emailEnabled();

        $view = view('hrd.applications.index', compact('applications', 'vacancies', 'filters', 'statuses', 'sorts', 'bulkStatuses', 'bulkLimit', 'emailEnabled'));

        return $this->filterView($request, $view, ['application-count', 'application-results']);
    }

    public function show(JobApplication $jobApplication): View
    {
        $jobApplication->load(['vacancy', 'applicant', 'histories.actor', 'promptAi']);

        return view('hrd.applications.show', [
            'application' => $jobApplication,
            'interviewCriteria' => $jobApplication->vacancy->kriteriaSeleksi()->where('dinilai_dari', 'wawancara')->get(),
            'statuses' => self::statuses(),
            'cvViewable' => ResumeFile::isViewable($jobApplication),
            'emailEnabled' => self::emailEnabled(),
        ]);
    }

    public function downloadResume(Request $request, JobApplication $jobApplication): StreamedResponse
    {
        return ResumeFile::response($jobApplication, $request->boolean('unduh'));
    }

    public function updateStatus(Request $request, JobApplication $jobApplication): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(self::statuses()))],
            'note' => ['nullable', 'string', 'max:1000'],
            'interview_date' => ['nullable', 'required_if:status,interview', 'date_format:Y-m-d', 'after_or_equal:today'],
            'interview_time' => ['nullable', 'required_if:status,interview', 'date_format:H:i'],
            'interview_location' => ['nullable', 'required_if:status,interview', 'string', 'max:255'],
        ], [
            'interview_date.required_if' => 'Isi tanggal wawancara.',
            'interview_date.after_or_equal' => 'Tanggal wawancara tidak boleh di masa lalu.',
            'interview_time.required_if' => 'Isi jam wawancara.',
            'interview_location.required_if' => 'Isi tempat atau link wawancara.',
        ]);

        $interviewAt = $data['status'] === 'interview'
            ? Carbon::createFromFormat('Y-m-d H:i', $data['interview_date'].' '.$data['interview_time'])->startOfMinute()
            : null;
        $location = $data['status'] === 'interview' ? trim($data['interview_location']) : null;

        $rescheduled = $data['status'] === 'interview' && $jobApplication->status === 'interview'
            && (! $jobApplication->jadwal_wawancara || ! $interviewAt->equalTo($jobApplication->jadwal_wawancara) || $location !== $jobApplication->lokasi_wawancara);

        if ($data['status'] === $jobApplication->status && ! $rescheduled) {
            return back()->with('success', 'Status lamaran tidak berubah.');
        }

        $emailSent = $this->applyStatus($jobApplication, $data['status'], $data['note'] ?? null, $request->user()->id, $interviewAt, $location);
        $what = $rescheduled ? 'Jadwal wawancara diperbarui' : 'Status berhasil diperbarui';

        return match ($emailSent) {
            null => back()->with('success', "{$what}. Email ke kandidat tidak dikirim karena pengiriman email sedang nonaktif."),
            false => back()->withErrors(['email' => "{$what}, tetapi email ke kandidat gagal dikirim. Coba hubungi kandidat lewat email atau telepon secara langsung."]),
            true => back()->with('success', "{$what} dan email pemberitahuan berhasil dikirim ke kandidat."),
        };
    }

    /**
     * HRD's own notes on a candidate (e.g. the interview result). Never shown or emailed to the candidate.
     */
    public function updateNote(Request $request, JobApplication $jobApplication): RedirectResponse
    {
        $data = $request->validate([
            'internal_note' => ['nullable', 'string', 'max:3000'],
        ], [
            'internal_note.max' => 'Catatan maksimal 3000 karakter.',
        ]);

        $jobApplication->update(['catatan_hrd' => trim((string) ($data['internal_note'] ?? '')) ?: null]);

        return back()->with('success', 'Catatan internal disimpan.');
    }

    /**
     * Moves several candidates to the same stage at once, e.g. telling everyone who did not pass.
     */
    public function bulkStatus(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'application_ids' => ['required', 'array', 'min:1', 'max:'.self::BULK_STATUS_LIMIT],
            'application_ids.*' => ['required', 'integer', 'distinct', 'exists:lamaran,id'],
            'bulk_status' => ['required', Rule::in(ApplicationStatus::BULK)],
            'bulk_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'application_ids.required' => 'Centang dulu kandidat yang ingin diubah statusnya.',
            'application_ids.max' => 'Ubah status paling banyak '.self::BULK_STATUS_LIMIT.' kandidat sekaligus.',
            'bulk_status.required' => 'Pilih status baru untuk kandidat terpilih.',
        ]);

        $applications = JobApplication::with('vacancy')->whereIn('id', $data['application_ids'])->get()
            ->reject(fn (JobApplication $application) => $application->status === $data['bulk_status']);

        if ($applications->isEmpty()) {
            return back()->with('success', 'Semua kandidat terpilih sudah berstatus '.ApplicationStatus::label($data['bulk_status']).'.');
        }

        $failed = [];
        foreach ($applications as $application) {
            $sent = $this->applyStatus($application, $data['bulk_status'], $data['bulk_note'] ?? null, $request->user()->id);
            if ($sent === false) {
                $failed[] = $application->nama_lengkap;
            }
        }

        $message = "Status {$applications->count()} kandidat diubah menjadi ".ApplicationStatus::label($data['bulk_status']).'.';

        if ($failed) {
            return back()->withErrors(['email' => $message.' Email gagal dikirim ke: '.implode(', ', $failed).'. Hubungi mereka secara langsung.']);
        }

        return back()->with('success', $message.(self::emailEnabled() ? ' Email pemberitahuan sudah dikirim.' : ' Email tidak dikirim karena pengiriman email sedang nonaktif.'));
    }

    /**
     * Saves the new stage with its history entry, then emails the candidate.
     * Returns null when email is switched off, otherwise whether the email went out.
     */
    private function applyStatus(JobApplication $application, string $status, ?string $note, int $actorId, ?Carbon $interviewAt = null, ?string $location = null): ?bool
    {
        $previousStatus = $application->status;

        DB::transaction(function () use ($application, $status, $note, $actorId, $interviewAt, $location, $previousStatus) {
            $changes = ['status' => $status];
            if ($status === 'interview') {
                $changes += ['jadwal_wawancara' => $interviewAt, 'lokasi_wawancara' => $location];
            }
            $application->update($changes);

            $description = collect([
                $status === 'interview' ? 'Jadwal wawancara: '.$application->interviewSchedule().' · '.$location.'.' : null,
                $note,
            ])->filter()->implode(' ');

            ApplicationHistory::create([
                'id_lamaran' => $application->id,
                'id_pengguna' => $actorId,
                'jenis' => 'status',
                'status_awal' => $previousStatus,
                'status_baru' => $status,
                'judul' => $status === $previousStatus ? 'Jadwal wawancara diperbarui' : 'Status diperbarui menjadi '.ApplicationStatus::label($status),
                'keterangan' => $description !== '' ? $description : null,
            ]);
        });

        if (! self::emailEnabled()) {
            Log::info('Application status updated; candidate email was not sent because MAIL_MAILER is configured as log.', [
                'application_id' => $application->id,
            ]);

            return null;
        }

        try {
            Mail::to($application->email)->send(new ApplicationStatusUpdated($application, $note));
        } catch (Throwable $exception) {
            Log::error('Application status email could not be sent.', [
                'application_id' => $application->id,
                'exception' => $exception,
            ]);

            return false;
        }

        return true;
    }

    private static function emailEnabled(): bool
    {
        return config('mail.default') !== 'log';
    }

    public function analyze(Request $request, JobApplication $jobApplication, GeminiCvScreeningService $screening): RedirectResponse
    {
        return $this->analyzeApplications($request, collect([$jobApplication]), $screening);
    }

    public function batchAnalyze(Request $request, GeminiCvScreeningService $screening): RedirectResponse
    {
        $validated = $request->validate([
            'application_ids' => ['required', 'array', 'min:1', 'max:5'],
            'application_ids.*' => ['required', 'integer', 'distinct', 'exists:lamaran,id'],
        ]);
        $applications = JobApplication::with('vacancy')->whereIn('id', $validated['application_ids'])->get();

        return $this->analyzeApplications($request, $applications, $screening);
    }

    public function analyzePending(GeminiCvScreeningService $screening): RedirectResponse
    {
        if (! $screening->isConfigured()) {
            return back()->withErrors(['analysis' => 'GEMINI_API_KEY belum dikonfigurasi. Isi API key pada file .env lalu coba lagi.']);
        }

        $pending = JobApplication::whereNull('skor_ai')->oldest()->limit(self::PENDING_ANALYSIS_LIMIT)->get();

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
                    'analysis' => 'Analisis '.($application->nama_lengkap ?? 'kandidat').' gagal: '.$exception->getMessage().($analyzed ? " {$analyzed} kandidat sebelumnya telah selesai dianalisis." : ''),
                ]);
            }

            $analyzed++;
        }

        return back()->with('success', "{$analyzed} CV berhasil dianalisis. Skor dan bukti hanya rekomendasi; HRD tetap memutuskan hasil seleksi.");
    }

    private static function statuses(): array
    {
        return ApplicationStatus::LABELS;
    }
}
