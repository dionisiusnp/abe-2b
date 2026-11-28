<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvitationRequest;
use App\Mail\UserInvitationMail;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    /**
     * Daftar pengguna + form undang (Section 3.1 "Manajemen User").
     * Aksi lain (reset password, nonaktifkan, ubah role) dibangun di Fase 4.
     */
    public function index(Request $request): View
    {
        return view('users.index', [
            'users' => User::with('invitations')->orderBy('name')->get(),
            'roles' => \Spatie\Permission\Models\Role::orderBy('name')->pluck('name'),
        ]);
    }

    /**
     * Buat akun + kirim undangan email berisi token (bukan password plaintext).
     * Mengirim ulang membatalkan undangan lama — token lama otomatis tidak berlaku.
     */
    public function store(StoreInvitationRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $email = strtolower(trim($validated['email']));

        $user = User::where('email', $email)->first();

        if ($user !== null) {
            if ($user->pendingInvitations()->doesntExist()) {
                return back()->withErrors(['email' => __('invitation.email_exists')]);
            }

            // Resend: undangan lama dicabut, token lama mati (Section 7).
            $user->pendingInvitations()->delete();
            $user->name = $validated['name'];
            $user->save();
        } else {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $email,
                // Password acak tak terkirim ke siapa pun; user menetapkan sendiri lewat tautan.
                'password' => Str::random(40),
                'email_verified_at' => now(),
                'must_change_password' => true,
            ]);
        }

        $token = Str::random(40);

        $invitation = UserInvitation::create([
            'user_id' => $user->getKey(),
            'email' => $email,
            'role' => $validated['role'],
            'token_hash' => hash('sha256', $token),
            'invited_by' => $request->user()->getKey(),
            'expires_at' => now()->addDays((int) config('auth.invitation_ttl_days')),
        ]);

        Mail::to($email)->send(new UserInvitationMail(
            $invitation,
            route('invitations.show', $token),
        ));

        return redirect()
            ->route('users.index')
            ->with('status', __('users.invited', ['email' => $email]));
    }
}
