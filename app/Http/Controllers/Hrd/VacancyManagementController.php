<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Models\KriteriaSeleksi;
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
        $columns = $this->columns($request);
        $criteria = $this->criteria($request);

        $vacancy = DB::transaction(function () use ($columns, $criteria) {
            $vacancy = Vacancy::create($columns);
            $vacancy->saveKriteria($criteria);

            return $vacancy;
        });

        return to_route('hrd.vacancies.edit', $vacancy)->with('success', 'Lowongan berhasil dibuat.');
    }

    public function edit(Vacancy $vacancy): View
    {
        $vacancy->load('kriteriaSeleksi');

        return view('hrd.vacancies.form', compact('vacancy'));
    }

    public function update(Request $request, Vacancy $vacancy): RedirectResponse
    {
        $columns = $this->columns($request, $vacancy);
        $criteria = $this->criteria($request);

        DB::transaction(function () use ($vacancy, $columns, $criteria) {
            $vacancy->update($columns);
            $vacancy->saveKriteria($criteria);
        });

        return to_route('hrd.vacancies.edit', $vacancy)->with('success', 'Perubahan lowongan berhasil disimpan.');
    }

    /**
     * Validates the form and turns its fields into the lowongan table's columns.
     */
    private function columns(Request $request, ?Vacancy $vacancy = null): array
    {
        $data = $this->validated($request);

        return [
            'judul' => $data['title'],
            'slug' => $this->uniqueSlug($data['title'], $vacancy),
            'departemen' => $data['department'],
            'lokasi' => $data['location'],
            'jenis_pekerjaan' => $data['employment_type'],
            'sistem_kerja' => $data['workplace'],
            'rentang_gaji' => $data['salary_range'] ?? null,
            'deskripsi' => $data['description'],
            'aktif' => $request->boolean('is_active'),
            'tanggal_tutup' => $data['closes_at'] ?? null,
        ];
    }

    /**
     * Applications and their history are removed by the database cascade; the CV files are removed here
     * so no candidate data is left behind.
     */
    public function destroy(Vacancy $vacancy): RedirectResponse
    {
        $resumePaths = $vacancy->applications()->pluck('file_cv')->filter()->all();
        $title = $vacancy->judul;

        DB::transaction(fn () => $vacancy->delete());
        Storage::disk('local')->delete($resumePaths);

        return to_route('hrd.vacancies.index')->with('success', 'Lowongan "'.$title.'" beserta '.count($resumePaths).' lamaran dan CV-nya berhasil dihapus.');
    }

    public function close(Vacancy $vacancy): RedirectResponse
    {
        $vacancy->update(['aktif' => false]);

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
            'closes_at' => ['nullable', 'date'],
        ]);
    }

    /**
     * The criteria rows of the form; rows left empty are ignored.
     *
     * @return array<int, array{nama_kriteria: string, bobot: int}>
     */
    private function criteria(Request $request): array
    {
        $request->validate([
            'criteria' => ['required', 'array', 'max:'.(KriteriaSeleksi::MAX_PER_VACANCY + 5)],
            'criteria.*.name' => ['nullable', 'string', 'max:300'],
            'criteria.*.weight' => ['nullable', 'integer', Rule::in(array_keys(KriteriaSeleksi::WEIGHTS))],
            'criteria.*.source' => ['nullable', Rule::in(array_keys(KriteriaSeleksi::SOURCES))],
            'criteria.*.required' => ['nullable', 'boolean'],
        ], [
            'criteria.required' => 'Tambahkan minimal satu kriteria seleksi.',
            'criteria.*.name.max' => 'Nama kriteria maksimal 300 karakter.',
            'criteria.*.weight.in' => 'Bobot kriteria harus antara 1 dan 5.',
        ]);

        $criteria = collect($request->input('criteria'))
            ->filter(fn (mixed $row): bool => is_array($row) && trim((string) ($row['name'] ?? '')) !== '')
            ->map(fn (array $row): array => [
                'nama_kriteria' => trim($row['name']),
                'bobot' => (int) ($row['weight'] ?? 3) ?: 3,
                'dinilai_dari' => ($row['source'] ?? 'cv') === 'wawancara' ? 'wawancara' : 'cv',
                'syarat_wajib' => filter_var($row['required'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ])
            ->values()
            ->all();

        if ($criteria === []) {
            throw ValidationException::withMessages(['criteria' => 'Tambahkan minimal satu kriteria seleksi.']);
        }

        if (! in_array('cv', array_column($criteria, 'dinilai_dari'), true)) {
            throw ValidationException::withMessages(['criteria' => 'Minimal satu kriteria harus dinilai dari CV, agar CV pelamar bisa dianalisis AI.']);
        }

        if (count($criteria) > KriteriaSeleksi::MAX_PER_VACANCY) {
            throw ValidationException::withMessages(['criteria' => 'Maksimal '.KriteriaSeleksi::MAX_PER_VACANCY.' kriteria per lowongan.']);
        }

        return $criteria;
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
