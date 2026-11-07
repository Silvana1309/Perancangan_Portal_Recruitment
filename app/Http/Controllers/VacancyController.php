<?php

namespace App\Http\Controllers;

use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VacancyController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'position' => ['nullable', 'string', 'max:150'],
            'department' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:100'],
            'employment_type' => ['nullable', 'string', 'max:50'],
            'workplace' => ['nullable', 'string', 'max:50'],
        ]);

        $vacancies = $this->openVacancies()
            ->when($filters['position'] ?? null, fn ($query, $position) => $query->where('title', $position))
            ->when($filters['department'] ?? null, fn ($query, $department) => $query->where('department', $department))
            ->when($filters['location'] ?? null, fn ($query, $location) => $query->where('location', $location))
            ->when($filters['employment_type'] ?? null, fn ($query, $type) => $query->where('employment_type', $type))
            ->when($filters['workplace'] ?? null, fn ($query, $workplace) => $query->where('workplace', $workplace))
            ->latest()
            ->paginate(6)
            ->withQueryString();

        // Position, department and location come from what is actually open; job type and work arrangement are fixed lists.
        $options = fn (string $column) => $this->openVacancies()->distinct()->orderBy($column)->pluck($column);

        return view('vacancies.index', [
            'vacancies' => $vacancies,
            'positions' => $options('title'),
            'departments' => $options('department'),
            'locations' => $options('location'),
            'employmentTypes' => Vacancy::EMPLOYMENT_TYPES,
            'workplaces' => Vacancy::WORKPLACES,
            'filters' => $filters,
        ]);
    }

    public function show(Vacancy $vacancy): View
    {
        abort_unless($vacancy->is_active && (! $vacancy->closes_at || $vacancy->closes_at->isToday() || $vacancy->closes_at->isFuture()), 404);

        return view('vacancies.show', compact('vacancy'));
    }

    private function openVacancies(): Builder
    {
        return Vacancy::query()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('closes_at')->orWhereDate('closes_at', '>=', today());
            });
    }
}
