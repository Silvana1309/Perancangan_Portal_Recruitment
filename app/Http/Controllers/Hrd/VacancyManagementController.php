<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Models\Vacancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VacancyManagementController extends Controller
{
    public function index(): View
    {
        $vacancies = Vacancy::withCount('applications')->latest()->paginate(10);

        return view('hrd.vacancies.index', compact('vacancies'));
    }

    public function create(): View
    {
        return view('hrd.vacancies.form', ['vacancy' => new Vacancy]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['requirements'] = $this->requirements($data['requirements_text']);
        $this->ensureRequirements($data['requirements']);
        $data['is_active'] = $request->boolean('is_active');
        unset($data['requirements_text']);
        $vacancy = Vacancy::create($data);

        return to_route('hrd.vacancies.edit', $vacancy)->with('success', 'Lowongan berhasil dibuat.');
    }

    public function edit(Vacancy $vacancy): View
    {
        return view('hrd.vacancies.form', compact('vacancy'));
    }

    public function update(Request $request, Vacancy $vacancy): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['title'], $vacancy);
        $data['requirements'] = $this->requirements($data['requirements_text']);
        $this->ensureRequirements($data['requirements']);
        $data['is_active'] = $request->boolean('is_active');
        unset($data['requirements_text']);
        $vacancy->update($data);

        return to_route('hrd.vacancies.edit', $vacancy)->with('success', 'Perubahan lowongan berhasil disimpan.');
    }

    /**
     * Applications and their history are removed by the database cascade; the CV files are removed here
     * so no candidate data is left behind.
     */
    public function destroy(Vacancy $vacancy): RedirectResponse
    {
        $resumePaths = $vacancy->applications()->pluck('resume_path')->filter()->all();
        $title = $vacancy->title;

        DB::transaction(fn () => $vacancy->delete());
        Storage::disk('local')->delete($resumePaths);

        return to_route('hrd.vacancies.index')->with('success', 'Lowongan "'.$title.'" beserta '.count($resumePaths).' lamaran dan CV-nya berhasil dihapus.');
    }

    public function close(Vacancy $vacancy): RedirectResponse
    {
        $vacancy->update(['is_active' => false]);

        return to_route('hrd.vacancies.index')->with('success', 'Lowongan berhasil ditutup. Riwayat dan lamaran tetap tersimpan.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'department' => ['required', 'string', 'max:100'],
            'location' => ['required', 'string', 'max:100'],
            'employment_type' => ['required', Rule::in(Vacancy::EMPLOYMENT_TYPES)],
            'workplace' => ['required', Rule::in(Vacancy::WORKPLACES)],
            'salary_range' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:5000'],
            'requirements_text' => ['required', 'string', 'max:5000'],
            'closes_at' => ['nullable', 'date'],
        ]);
    }

    private function requirements(string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $text))
            ->map(fn (string $line): string => trim($line))
            ->filter()
            ->values()
            ->all();
    }

    private function ensureRequirements(array $requirements): void
    {
        if ($requirements === []) {
            throw ValidationException::withMessages([
                'requirements_text' => 'Tambahkan minimal satu kriteria posisi.',
            ]);
        }
    }

    private function uniqueSlug(string $title, ?Vacancy $vacancy = null): string
    {
        $slug = Str::slug($title);
        $candidate = $slug;
        $suffix = 2;

        while (Vacancy::where('slug', $candidate)->when($vacancy, fn ($query) => $query->whereKeyNot($vacancy->id))->exists()) {
            $candidate = $slug.'-'.$suffix++;
        }

        return $candidate;
    }
}
