<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

/**
 * Audit Log Viewer untuk superadmin (Fase 4, Section 3.1).
 *
 * Hanya baca. Filter: pencarian deskripsi, jenis log, dan pelaku.
 * Properti ditampilkan sebagai pasangan kunci-nilai; API key tidak pernah
 * masuk activity log (diuji di Fase 3).
 */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = Activity::query()
            ->with('causer')
            ->when($request->query('q'), function ($query, $term) {
                $term = trim((string) $term);

                $query->where(function ($inner) use ($term) {
                    $inner->where('description', 'like', '%'.$term.'%')
                        ->orWhere('log_name', 'like', '%'.$term.'%');
                });
            })
            ->when($request->query('log'), fn ($query, $log) => $query->where('log_name', $log))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('settings.audit.index', [
            'logs' => $logs,
            'q' => (string) $request->query('q', ''),
            'log' => (string) $request->query('log', ''),
            'logNames' => Activity::query()->distinct()->orderBy('log_name')->pluck('log_name'),
        ]);
    }
}
