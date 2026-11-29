<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateLlmSettingRequest;
use App\Models\LlmSetting;
use App\Services\Llm\LlmClient;
use App\Services\Llm\LlmException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Facades\Activity;

/**
 * Settings LLM global (Section 3.3) — hanya superadmin (`settings.manage`).
 *
 * Fase 3 membuat halaman minimal ini karena tombol "Test Connection" harus
 * ada sebelum fitur AI dipakai. Settings lain menyusul di Fase 4.
 */
class LlmSettingController extends Controller
{
    public function edit(): View
    {
        $this->authorize('manage', LlmSetting::class);

        return view('settings.llm.edit', [
            'setting' => LlmSetting::instance(),
            'providers' => config('llm.provider_labels'),
        ]);
    }

    public function update(UpdateLlmSettingRequest $request): RedirectResponse
    {
        $this->authorize('manage', LlmSetting::class);

        $setting = LlmSetting::current();
        $validated = $request->validated();

        $setting->fill([
            'provider' => $validated['provider'],
            'mode' => LlmSetting::MODE_CLOUD,
            'base_url' => $validated['base_url'],
            'model_name' => $validated['model_name'],
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($request->boolean('clear_api_key')) {
            $setting->storeApiKey('');
        } elseif (filled($validated['api_key'] ?? null)) {
            $setting->storeApiKey($validated['api_key']);
        }

        // Mengubah kredensial membatalkan hasil uji sebelumnya.
        if ($setting->isDirty(['provider', 'base_url', 'model_name', 'api_key'])) {
            $setting->forceFill(['last_tested_at' => null, 'last_test_ok' => null, 'last_test_message' => null]);
        }

        $setting->save();

        Activity::performedOn($setting)
            ->causedBy($request->user())
            ->withProperties(['action' => 'llm_settings_updated', 'is_active' => $setting->is_active])
            ->log('settings.llm.updated');

        return redirect()
            ->route('settings.llm.edit')
            ->with('status', __('settings.llm.toasts.saved'));
    }

    /** Uji koneksi memakai pengaturan yang sudah tersimpan. */
    public function test(Request $request, LlmClient $client): RedirectResponse
    {
        $this->authorize('manage', LlmSetting::class);

        $setting = LlmSetting::current();

        if (! $setting->hasUsableApiKey()) {
            return back()->withErrors(['llm' => __('settings.llm.errors.key_missing')]);
        }

        try {
            $client->ping($setting);
            $ok = true;
            $reason = null;
        } catch (LlmException $exception) {
            $ok = false;
            $reason = $exception->reason;
        } catch (\Throwable $exception) {
            report($exception);
            $ok = false;
            $reason = LlmException::UNREACHABLE;
        }

        $setting->forceFill([
            'last_tested_at' => now(),
            'last_test_ok' => $ok,
            'last_test_message' => $ok ? null : $reason,
        ])->save();

        Activity::performedOn($setting)
            ->causedBy($request->user())
            ->withProperties(['action' => 'llm_test_connection', 'ok' => $ok, 'reason' => $reason])
            ->log('settings.llm.tested');

        if (! $ok) {
            return back()->withErrors([
                'llm' => __('settings.llm.errors.test_failed', [
                    'reason' => __('settings.llm.reasons.'.($reason ?? LlmException::UNREACHABLE)),
                ]),
            ]);
        }

        return back()->with('status', __('settings.llm.toasts.test_ok'));
    }
}
