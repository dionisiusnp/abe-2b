<?php

namespace App\Http\Controllers;

use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Spatie\Activitylog\Facades\Activity;

/**
 * Pengaturan global — bagian umum (Fase 4, Section 3.1).
 *
 * Branding (nama, logo, favicon), bahasa default, zona waktu, dan
 * tombol panduan. Warna tema disimpan sebagai nilai tetapi belum
 * mengubah tampilan — redesain visual penuh di Fase 5.
 */
class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('settings.general.edit', [
            'name' => Settings::string('app.name', (string) config('app.name')),
            'locale' => Settings::string('app.locale'),
            'timezone' => Settings::string('app.display_timezone'),
            'logoPath' => Settings::get('app.logo_path'),
            'faviconPath' => Settings::get('app.favicon_path'),
            'themePrimary' => Settings::string('app.theme_primary'),
            'themeAccent' => Settings::string('app.theme_accent'),
            'helpEnabled' => Settings::bool('app.help_button_enabled'),
            'locales' => config('app.supported_locales', ['id', 'en']),
            'timezones' => config('app.timezone_choices', []),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'locale' => ['required', 'in:id,en'],
            'timezone' => ['required', 'timezone:all'],
            'theme_primary' => ['nullable', 'string', 'max:64'],
            'theme_accent' => ['nullable', 'string', 'max:64'],
            'help_button_enabled' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:png,svg,webp', 'max:512'],
            'favicon' => ['nullable', 'image', 'mimes:png,ico,svg', 'max:256'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
        ]);

        $values = [
            'app.name' => $validated['name'],
            'app.locale' => $validated['locale'],
            'app.display_timezone' => $validated['timezone'],
            'app.theme_primary' => $validated['theme_primary'] ?? null,
            'app.theme_accent' => $validated['theme_accent'] ?? null,
            'app.help_button_enabled' => $request->boolean('help_button_enabled'),
        ];

        if ($request->boolean('remove_logo')) {
            $values['app.logo_path'] = null;
            $this->deleteStored((string) Settings::get('app.logo_path'));
        }

        if ($request->hasFile('logo')) {
            $this->deleteStored((string) Settings::get('app.logo_path'));
            $values['app.logo_path'] = $request->file('logo')->store('branding', 'public');
        }

        if ($request->boolean('remove_favicon')) {
            $values['app.favicon_path'] = null;
            $this->deleteStored((string) Settings::get('app.favicon_path'));
        }

        if ($request->hasFile('favicon')) {
            $this->deleteStored((string) Settings::get('app.favicon_path'));
            $values['app.favicon_path'] = $request->file('favicon')->store('branding', 'public');
        }

        Settings::setMany($values);

        Activity::withProperties(['action' => 'settings_general_updated'])
            ->causedBy($request->user())
            ->log('settings.general.updated');

        return redirect()
            ->route('settings.general.edit')
            ->with('status', __('settings.general.toasts.saved'));
    }

    private function deleteStored(string $path): void
    {
        if ($path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
