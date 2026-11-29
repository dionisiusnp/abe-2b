<?php

namespace App\Http\Controllers;

use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Facades\Activity;

/** Maintenance mode dari UI (Fase 4). Superadmin tetap bisa masuk. */
class MaintenanceController extends Controller
{
    public function edit(): View
    {
        return view('settings.maintenance.edit', [
            'enabled' => Settings::bool('maintenance.enabled'),
            'message' => Settings::string('maintenance.message'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $enabled = $request->boolean('enabled');

        Settings::setMany([
            'maintenance.enabled' => $enabled,
            'maintenance.message' => $validated['message'] ?? null,
        ]);

        Activity::withProperties([
            'action' => $enabled ? 'maintenance_enabled' : 'maintenance_disabled',
        ])
            ->causedBy($request->user())
            ->log('settings.maintenance.updated');

        return redirect()
            ->route('settings.maintenance.edit')
            ->with('status', $enabled
                ? __('settings.maintenance.toasts.enabled')
                : __('settings.maintenance.toasts.disabled'));
    }
}
