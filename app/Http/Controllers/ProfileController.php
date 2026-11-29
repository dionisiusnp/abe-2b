<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;

/**
 * Hapus akun sendiri (dipertahankan dari Breeze). Profil dan kata sandi
 * pindah ke Pengaturan Akun (Fase 4) — `/profile` hanya mengalihkan.
 */
class ProfileController extends Controller
{
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Superadmin terakhir tidak bisa dihapus (Section 7) — cek backend.
        if (Gate::denies('delete', $user)) {
            return back()->withErrors(['password' => __('profile.last_superadmin')], 'userDeletion');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
