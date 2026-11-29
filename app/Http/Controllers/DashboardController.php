<?php

namespace App\Http\Controllers;

use App\Models\DiagnosisCase;
use App\Models\Recommendation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard panel `single` (Section 11.6, templat Dashboard).
 *
 * Semua angka berasal dari data nyata; tidak ada nilai contoh. Statistik
 * pengguna dan rekomendasi yang menunggu persetujuan hanya dihitung untuk
 * peran yang memang boleh melihatnya.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $canViewCases = $user->can('diagnoses.view');
        $canManageUsers = $user->can('users.manage');
        $canApprove = $user->can('diagnoses.approve');

        $stats = [
            'open' => null,
            'completed' => null,
            'pending' => null,
            'users' => null,
        ];

        if ($canViewCases) {
            $stats['open'] = DiagnosisCase::query()->where('status', DiagnosisCase::STATUS_OPEN)->count();
            $stats['completed'] = DiagnosisCase::query()->where('status', DiagnosisCase::STATUS_COMPLETED)->count();
            $stats['pending'] = Recommendation::query()->where('status', Recommendation::STATUS_PENDING)->count();
        }

        if ($canManageUsers) {
            $stats['users'] = User::query()->where('is_active', true)->count();
        }

        $recent = $canViewCases
            ? DiagnosisCase::query()
                ->with('latestRecommendation')
                ->latest()
                ->limit(10)
                ->get()
            : collect();

        $pending = $canViewCases && $canApprove
            ? Recommendation::query()
                ->where('status', Recommendation::STATUS_PENDING)
                ->with(['case', 'creator'])
                ->oldest()
                ->limit(5)
                ->get()
            : collect();

        return view('panel.dashboard', [
            'stats' => $stats,
            'recent' => $recent,
            'pending' => $pending,
            'canViewCases' => $canViewCases,
            'canCreateCase' => $user->can('diagnoses.manage'),
            'canApprove' => $canApprove,
        ]);
    }
}
