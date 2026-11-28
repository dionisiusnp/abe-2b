<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\FirstLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FirstLoginController extends Controller
{
    /**
     * Layar wajib ganti password & setuju syarat pada login pertama (Section 12.4).
     */
    public function create(Request $request): View
    {
        return view('auth.first-login', [
            'user' => $request->user(),
        ]);
    }

    public function store(FirstLoginRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if (isset($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->must_change_password = false;
        $user->terms_accepted_at = now();
        $user->terms_version = (string) config('legal.version');
        $user->save();

        return redirect()->intended(route('panel', absolute: false));
    }
}
