<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\AcceptInvitationRequest;
use App\Models\UserInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InvitationController extends Controller
{
    /**
     * Halaman terima undangan. Token dicari via hash SHA-256 —
     * kebocoran database tidak cukup untuk menerima undangan.
     */
    public function show(string $token): View
    {
        $invitation = $this->resolve($token);

        return view('auth.accept-invitation', [
            'invitation' => $invitation,
            'error' => $this->stateError($invitation),
        ]);
    }

    public function store(AcceptInvitationRequest $request, string $token): RedirectResponse
    {
        $invitation = $this->resolve($token);
        $error = $this->stateError($invitation);

        if ($error !== null) {
            return redirect()->route('invitations.show', $token)->with('error', $error);
        }

        $validated = $request->validated();

        $accepted = DB::transaction(function () use ($invitation, $validated): bool {
            // Penjaga race: hanya undangan aktif yang bisa ditandai diterima.
            $marked = UserInvitation::whereKey($invitation->getKey())
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->update(['accepted_at' => now()]);

            if ($marked === 0) {
                return false;
            }

            $user = $invitation->user;

            $user->name = $validated['name'];
            $user->password = $validated['password'];
            $user->must_change_password = false;
            $user->terms_accepted_at = now();
            $user->terms_version = (string) config('legal.version');
            $user->save();

            $user->assignRole($invitation->role);

            return true;
        });

        if (! $accepted) {
            return redirect()->route('invitations.show', $token)
                ->with('error', __('invitation.used'));
        }

        Auth::login($invitation->user);
        $request->session()->regenerate();

        return redirect()->route('panel');
    }

    private function resolve(string $token): ?UserInvitation
    {
        return UserInvitation::where('token_hash', hash('sha256', $token))->first();
    }

    /** Pesan spesifik untuk undangan yang tidak bisa dipakai (Section 7). */
    private function stateError(?UserInvitation $invitation): ?string
    {
        if ($invitation === null) {
            return __('invitation.invalid');
        }

        if ($invitation->isAccepted()) {
            return __('invitation.used');
        }

        if ($invitation->isExpired()) {
            return __('invitation.expired');
        }

        return null;
    }
}
