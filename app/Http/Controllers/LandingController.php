<?php

namespace App\Http\Controllers;

use App\Support\Landing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/**
 * Halaman publik (Section 4): landing dan dokumen legal.
 *
 * Landing memakai awalan URL untuk bahasa Inggris (Section 14.4):
 * Indonesia tanpa awalan, Inggris dengan `/en`. Bahasa ikut URL, bukan
 * sesi, supaya tautan yang dibagikan selalu tampil dalam bahasa yang sama.
 */
class LandingController extends Controller
{
    /** Landing `free` + `single`: profil penyelenggara, fitur, cara kerja, FAQ. */
    public function home(): View
    {
        App::setLocale(Landing::localeFromRoute(request()->route()?->getName()));

        return view('landing.home', [
            'supportEmail' => config('legal.support_email'),
        ]);
    }

    /** Dokumen legal per bahasa: terms, privacy, sla. */
    public function legal(string $document): View
    {
        $locale = Landing::localeFromRoute(request()->route()?->getName());
        App::setLocale($locale);

        abort_unless(in_array($document, ['terms', 'privacy', 'sla'], true), 404);

        $view = "landing.legal.{$locale}.{$document}";

        abort_unless(view()->exists($view), 404);

        return view($view);
    }

    /** Pengalih bahasa untuk auth dan panel (tanpa awalan URL). */
    public function updateLocale(Request $request, string $locale): RedirectResponse
    {
        if (in_array($locale, config('app.supported_locales'), true)) {
            cookie()->queue(cookie()->forever('locale', $locale));
        }

        return redirect()->back(fallback: route('home'));
    }
}
