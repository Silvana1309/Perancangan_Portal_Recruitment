<?php

namespace App\Http\Controllers;

use App\Jobs\AnalyzeApplicationCv;
use App\Models\ApplicationHistory;
use App\Models\JobApplication;
use App\Models\Vacancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
        abort_unless($jobApplication->user_id === $request->user()->id, 404);

        $jobApplication->load([
            'vacancy',
            'histories' => fn ($query) => $query->where('type', 'status')->latest(),
        ]);

        return view('applications.show', compact('jobApplication'));
    }

    public function downloadResume(Request $request, JobApplication $jobApplication): StreamedResponse
    {
        abort_unless($jobApplication->user_id === $request->user()->id, 404);
        abort_unless(Storage::disk('local')->exists($jobApplication->resume_path), 404);

        return Storage::disk('local')->download(
            $jobApplication->resume_path,
            'CV-'.str($jobApplication->full_name)->slug().'.'.pathinfo($jobApplication->resume_path, PATHINFO_EXTENSION),
        );
    }

    public function store(Request $request, Vacancy $vacancy): RedirectResponse
    {
        abort_unless($vacancy->is_active && (! $vacancy->closes_at || $vacancy->closes_at->isToday() || $vacancy->closes_at->isFuture()), 404);

        $user = $request->user();
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'cover_letter' => ['nullable', 'string', 'max:3000'],
            'resume' => ['required', 'file', 'mimes:pdf,docx', 'max:5120'],
        ], [
            'resume.unique' => 'Anda sudah mengirim lamaran untuk posisi ini.',
            'resume.required' => 'Silakan unggah CV Anda.',
            'resume.mimes' => 'CV harus berformat PDF atau DOCX.',
            'resume.max' => 'Ukuran CV maksimal 5 MB.',
        ]);

        if (JobApplication::query()->where('vacancy_id', $vacancy->id)->where('email', $user->email)->exists()) {
            return back()
                ->withErrors(['resume' => 'Anda sudah mengirim lamaran untuk posisi ini.'])
                ->withInput();
        }

        $resumePath = $request->file('resume')->store('resumes');
        $application = JobApplication::create([
            'vacancy_id' => $vacancy->id,
            'user_id' => $user->id,
            'full_name' => $user->name,
            'email' => $user->email,
            'phone' => $validated['phone'],
            'cover_letter' => $validated['cover_letter'] ?? null,
            'resume_path' => $resumePath,
            'status' => 'new',
        ]);

        ApplicationHistory::create([
            'job_application_id' => $application->id,
            'type' => 'status',
            'to_status' => 'new',
            'title' => 'Lamaran berhasil dikirim',
            'description' => 'Lamaran Anda telah diterima dan menunggu ditinjau oleh tim rekrutmen.',
        ]);

        AnalyzeApplicationCv::dispatchAfterResponse($application);

        return to_route('applications.show', $application)
            ->with('success', 'Lamaran berhasil dikirim. Anda dapat memantau statusnya di halaman ini.');
    }
}
