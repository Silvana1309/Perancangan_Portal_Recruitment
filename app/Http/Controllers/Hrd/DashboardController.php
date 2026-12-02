<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\Vacancy;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'active_vacancies' => Vacancy::query()->where('aktif', true)->count(),
            'applications' => JobApplication::count(),
            'new' => JobApplication::where('status', 'new')->count(),
            'interviews' => JobApplication::where('status', 'interview')->count(),
            'accepted' => JobApplication::where('status', 'accepted')->count(),
        ];

        $recentApplications = JobApplication::with('vacancy')
            ->latest()
            ->limit(7)
            ->get();

        // The candidates HRD should look at first: still waiting for a decision, strongest CV first, unanalyzed last.
        $toReview = JobApplication::with('vacancy')
            ->whereIn('status', ['new', 'reviewing'])
            ->orderByRaw('skor_ai IS NULL')
            ->orderByDesc('skor_ai')
            ->oldest()
            ->limit(6)
            ->get();

        $oldestNew = JobApplication::where('status', 'new')->oldest()->value('dibuat_pada');

        $pipeline = JobApplication::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('hrd.dashboard', compact('stats', 'recentApplications', 'pipeline', 'toReview', 'oldestNew'));
    }
}
