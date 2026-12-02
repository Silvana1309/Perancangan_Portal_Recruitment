<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Models\KategoriSkor;
use App\Models\KriteriaSeleksi;
use App\Models\Vacancy;
use App\Support\ScoreBand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * One page where HRD sees and manages everything that decides the CV score: the criteria and weights of each
 * vacancy, the scoring formula, and the score categories (Cocok / Cukup cocok / Kurang cocok).
 */
class SelectionCriteriaController extends Controller
{
    public function index(): View
    {
        $vacancies = Vacancy::with('kriteriaSeleksi')->orderByDesc('aktif')->orderBy('judul')->get();
        $categories = $this->categories();
        $weights = KriteriaSeleksi::WEIGHTS;

        return view('hrd.selection.index', compact('vacancies', 'categories', 'weights'));
    }

    public function updateCategories(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'categories' => ['required', 'array', 'size:3'],
            'categories.*.name' => ['required', 'string', 'max:50'],
            'categories.*.advice' => ['required', 'string', 'max:150'],
            'categories.0.min' => ['required', 'integer', 'between:2,100'],
            'categories.1.min' => ['required', 'integer', 'between:1,99'],
        ], [
            'categories.*.name.required' => 'Nama kategori wajib diisi.',
            'categories.*.advice.required' => 'Saran untuk HRD wajib diisi.',
            'categories.*.min.between' => 'Skor minimum harus antara :min dan :max.',
        ]);

        $rows = $data['categories'];
        $rows[2]['min'] = 0; // the lowest category always starts at 0, so every score has a category

        if ($rows[0]['min'] <= $rows[1]['min']) {
            throw ValidationException::withMessages([
                'categories.0.min' => 'Skor minimum "'.$rows[0]['name'].'" harus lebih tinggi dari "'.$rows[1]['name'].'".',
            ]);
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $index => $row) {
                KategoriSkor::updateOrCreate(['urutan' => $index + 1], [
                    'nama_kategori' => trim($row['name']),
                    'skor_minimum' => (int) $row['min'],
                    'saran' => trim($row['advice']),
                ]);
            }
        });

        ScoreBand::forget();

        return to_route('hrd.selection.index')->with('success', 'Kategori skor berhasil disimpan dan langsung dipakai di seluruh dashboard.');
    }

    /**
     * @return array<int, array{name: string, min: int, advice: string, key: string, range: string}>
     */
    private function categories(): array
    {
        return array_map(fn (array $band): array => [
            'name' => $band['label'],
            'min' => $band['min'],
            'advice' => $band['advice'],
            'key' => $band['key'],
            'range' => $band['range'],
        ], ScoreBand::all());
    }
}
