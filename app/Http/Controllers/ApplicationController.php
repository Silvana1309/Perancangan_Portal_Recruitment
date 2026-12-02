<?php

namespace App\Http\Controllers;

use App\Jobs\AnalyzeApplicationCv;
use App\Models\ApplicationHistory;
use App\Models\JobApplication;
use App\Models\Vacancy;
use App\Support\ResumeFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $applications = $request->user()->jobApplications()
            ->with('vacancy')
            ->latest()
            ->paginate(8);

        return view('applications.index', compact('applications'));
    }

    public function show(Request $request, JobApplication $jobApplication): View
    {
        abort_unless($jobApplication->id_pengguna === $request->user()->id, 404);

        $jobApplication->load([
            'vacancy',
            'histories' => fn ($query) => $query->where('jenis', 'status')->latest(),
        ]);

        return view('applications.show', [
            'jobApplication' => $jobApplication,
            'startAnalysis' => $this->awaitsFirstAnalysis($jobApplication),
        ]);
    }

    /**
     * Started in the background by the status page, so the applicant never waits for the AI. Only the owner can
     * start it, only once per application, and HRD can still analyze anything that was missed.
     */
    public function startAnalysis(Request $request, JobApplication $jobApplication): Response
    {
        abort_unless($jobApplication->id_pengguna === $request->user()->id, 404);

        if ($this->awaitsFirstAnalysis($jobApplication)) {
            ignore_user_abort(true); // finish even if the applicant leaves the page
            AnalyzeApplicationCv::dispatchSync($jobApplication);
        }

        return response()->noContent();
    }

    private function awaitsFirstAnalysis(JobApplication $application): bool
    {
        return $application->skor_ai === null
            && ! $application->histories()->where('jenis', 'screening')->exists();
    }

    public function downloadResume(Request $request, JobApplication $jobApplication): StreamedResponse
    {
        abort_unless($jobApplication->id_pengguna === $request->user()->id, 404);

        return ResumeFile::response($jobApplication, $request->boolean('unduh'));
    }

    public function store(Request $request, Vacancy $vacancy): RedirectResponse
    {
        abort_unless($vacancy->isOpen(), 404);

        $user = $request->user();
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 \-]{7,19}$/'],
            'cover_letter' => ['nullable', 'string', 'max:3000'],
            'resume' => ['required', 'file', 'mimes:pdf,docx', 'max:5120'],
            // The CV is sent to Google Gemini, so the applicant has to agree to it explicitly; the time is stored.
            'ai_consent' => ['accepted'],
        ], [
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, contoh 081234567890 atau +6281234567890.',
            'ai_consent.accepted' => 'Centang persetujuan analisis CV dengan AI untuk mengirim lamaran.',
            'resume.unique' => 'Kamu sudah mengirim lamaran untuk posisi ini.',
            'resume.required' => 'Silakan unggah CV kamu.',
            'resume.mimes' => 'CV harus berformat PDF atau DOCX.',
            'resume.max' => 'Ukuran CV maksimal 5 MB.',
        ]);

        if (JobApplication::query()->where('id_lowongan', $vacancy->id)->where('email', $user->email)->exists()) {
            return back()
                ->withErrors(['resume' => 'Kamu sudah mengirim lamaran untuk posisi ini.'])
                ->withInput();
        }

        $resumePath = $request->file('resume')->store('resumes');
        $application = JobApplication::create([
            'id_lowongan' => $vacancy->id,
            'id_pengguna' => $user->id,
            'nama_lengkap' => $user->nama,
            'email' => $user->email,
            'no_telepon' => $validated['phone'],
            'surat_lamaran' => $validated['cover_letter'] ?? null,
            'file_cv' => $resumePath,
            'persetujuan_ai_pada' => now(),
            'status' => 'new',
        ]);

        ApplicationHistory::create([
            'id_lamaran' => $application->id,
            'jenis' => 'status',
            'status_baru' => 'new',
            'judul' => 'Lamaran berhasil dikirim',
            'keterangan' => 'Lamaranmu telah diterima dan menunggu ditinjau oleh tim rekrutmen.',
        ]);

        if (! $user->no_telepon) {
            $user->update(['no_telepon' => $validated['phone']]);
        }

        // Hosting with PHP-FPM/LiteSpeed sends the page first and analyzes afterwards. The local development server
        // cannot finish a response early, so there the status page starts the analysis instead (startAnalysis).
        if (function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request')) {
            AnalyzeApplicationCv::dispatchAfterResponse($application);
        }

        return to_route('applications.show', $application)
            ->with('success', 'Lamaran berhasil dikirim. Kamu dapat memantau statusnya di halaman ini.');
    }
}
