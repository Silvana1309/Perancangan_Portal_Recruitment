<?php

namespace App\Http\Controllers;

use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class VacancyController extends Controller
{
    public function index(Request $request): View|Response
    {
        $filters = $request->validate([
            'position' => ['nullable', 'string', 'max:150'],
            'department' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:100'],
            'employment_type' => ['nullable', 'string', 'max:50'],
            'workplace' => ['nullable', 'string', 'max:50'],
        ]);

        $vacancies = $this->openVacancies()
            ->when($filters['position'] ?? null, fn ($query, $position) => $query->where('judul', $position))
            ->when($filters['department'] ?? null, fn ($query, $department) => $query->where('departemen', $department))
            ->when($filters['location'] ?? null, fn ($query, $location) => $query->where('lokasi', $location))
            ->when($filters['employment_type'] ?? null, fn ($query, $type) => $query->where('jenis_pekerjaan', $type))
            ->when($filters['workplace'] ?? null, fn ($query, $workplace) => $query->where('sistem_kerja', $workplace))
            ->latest()
            ->paginate(6)
            ->withQueryString();

        // Position, department and location come from what is actually open; job type and work arrangement are fixed lists.
        $options = fn (string $column) => $this->openVacancies()->distinct()->orderBy($column)->pluck($column);

        $view = view('vacancies.index', [
            'vacancies' => $vacancies,
            'positions' => $options('judul'),
            'departments' => $options('departemen'),
            'locations' => $options('lokasi'),
            'employmentTypes' => Vacancy::EMPLOYMENT_TYPES,
            'workplaces' => Vacancy::WORKPLACES,
            'filters' => $filters,
            // Facts about what is open right now, for the hero, independent of the filters.
            'openSummary' => [
                'count' => $this->openVacancies()->count(),
                'locations' => $options('lokasi'),
                'workplaces' => $this->openVacancies()->distinct()->pluck('sistem_kerja')
                    ->sortBy(fn (string $workplace) => array_search($workplace, Vacancy::WORKPLACES, true))->values(),
            ],
        ]);

        return $this->filterView($request, $view, ['vacancy-count', 'vacancy-results']);
    }

    public function show(Vacancy $vacancy): View
    {
        // A closed vacancy stays readable (links shared earlier keep working) but shows that it no longer accepts applications.
        return view('vacancies.show', compact('vacancy'));
    }

    private function openVacancies(): Builder
    {
        return Vacancy::query()
            ->where('aktif', true)
            ->where(function ($query) {
                $query->whereNull('tanggal_tutup')->orWhereDate('tanggal_tutup', '>=', today());
            });
    }
}
