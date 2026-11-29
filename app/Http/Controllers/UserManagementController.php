<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvitationRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Mail\UserInvitationMail;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Activitylog\Facades\Activity;
use Spatie\Permission\Models\Role;

/**
 * Manajemen user superadmin (Fase 4, Section 3.1): undang, ubah, nonaktifkan,
 * reset password, kirim ulang undangan, hapus. Superadmin terakhir dilindungi
 * backend lewat UserPolicy (Section 7).
 */
class UserManagementController extends Controller
{
    /** Daftar pengguna + form undang. */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->with(['invitations', 'roles'])
            ->when($request->query('q'), function ($query, $term) {
                $term = trim((string) $term);

                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', '%'.$term.'%')
                        ->orWhere('email', 'like', '%'.$term.'%');
                });
            })
            ->when($request->query('status') === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->get();

        return view('users.index', [
            'users' => $users,
            'roles' => Role::orderBy('name')->pluck('name'),
            'q' => (string) $request->query('q', ''),
            'statusFilter' => $request->query('status'),
        ]);
    }

    /** Form ubah nama, email, dan role. */
    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.edit', [
            'user' => $user,
            'roles' => Role::orderBy('name')->pluck('name'),
            'currentRole' => $user->roles()->first()?->name
                ?? $user->pendingInvitations()->latest()->first()?->role
                ?? 'member',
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
            $user->forceFill([
                'name' => $validated['name'],
                'is_active' => true,
            ])->save();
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

        $this->sendInvitation($user, $validated['role'], $request->user());

        return redirect()
            ->route('users.index')
            ->with('status', __('users.invited', ['email' => $email]));
    }

    /** Ubah nama, email, dan role pengguna. */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validated();
        $role = $validated['role'];

        // Menurunkan role superadmin terakhir diblokir di server.
        if ($user->hasRole('superadmin') && $role !== 'superadmin'
            && $request->user()->cannot('demote', $user)) {
            return back()->withErrors(['role' => __('users.errors.last_superadmin')]);
        }

        DB::transaction(function () use ($user, $validated, $role): void {
            $user->forceFill([
                'name' => $validated['name'],
                'email' => strtolower(trim($validated['email'])),
            ])->save();

            if ($user->getRoleNames()->all() !== [$role]) {
                if ($user->roles()->exists() || $user->pendingInvitations()->doesntExist()) {
                    $user->syncRoles([$role]);
                } else {
                    $user->pendingInvitations()->update(['role' => $role]);
                }
            }
        });

        Activity::performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['action' => 'user_updated', 'role' => $role])
            ->log('users.updated');

        return redirect()
            ->route('users.index')
            ->with('status', __('users.toasts.updated', ['name' => $user->name]));
    }

    /** Aktifkan / nonaktifkan akun. Penonaktifan mencabut sesi aktif. */
    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        if ($user->getKey() === $request->user()->getKey()) {
            return back()->withErrors(['user' => __('users.errors.cannot_deactivate_self')]);
        }

        $deactivating = $user->is_active;

        if ($deactivating && $request->user()->cannot('deactivate', $user)) {
            return back()->withErrors(['user' => __('users.errors.last_superadmin')]);
        }

        $user->forceFill(['is_active' => ! $deactivating])->save();

        if ($deactivating) {
            DB::table('sessions')
                ->where('user_id', $user->getKey())
                ->delete();
        }

        Activity::performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['action' => $deactivating ? 'user_deactivated' : 'user_activated'])
            ->log('users.status_changed');

        return redirect()
            ->route('users.index')
            ->with('status', $deactivating
                ? __('users.toasts.deactivated', ['name' => $user->name])
                : __('users.toasts.activated', ['name' => $user->name]));
    }

    /** Kirim ulang undangan: token lama dibatalkan, token baru dikirim. */
    public function resendInvitation(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $previous = $user->pendingInvitations()->latest()->first();

        if ($previous === null) {
            return back()->withErrors(['user' => __('users.errors.no_pending_invitation')]);
        }

        $user->pendingInvitations()->delete();

        $this->sendInvitation($user, $previous->role, $request->user());

        return redirect()
            ->route('users.index')
            ->with('status', __('users.toasts.invitation_resent', ['email' => $user->email]));
    }

    /**
     * Reset password oleh superadmin: password sementara ditampilkan sekali
     * di layar (bukan email plaintext) dan wajib diganti saat masuk.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $temporary = Str::password(16, symbols: false);

        $user->forceFill([
            'password' => $temporary,
            'must_change_password' => true,
        ])->save();

        DB::table('sessions')->where('user_id', $user->getKey())->delete();

        Activity::performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['action' => 'password_reset_by_admin'])
            ->log('users.password_reset');

        return redirect()
            ->route('users.index')
            ->with('status', __('users.toasts.password_reset', ['name' => $user->name]))
            ->with('temporary_password', [
                'label' => __('users.temporary_password', ['name' => $user->name]),
                'value' => $temporary,
            ]);
    }

    /** Hapus akun dari daftar. Data kasus/rekomendasi tetap tersimpan. */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        if ($user->getKey() === $request->user()->getKey()) {
            return back()->withErrors(['user' => __('users.errors.cannot_delete_self')]);
        }

        $name = $user->name;

        DB::transaction(function () use ($user): void {
            $user->pendingInvitations()->delete();
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
            $user->delete();
        });

        Activity::withProperties(['action' => 'user_deleted', 'name' => $name])
            ->causedBy($request->user())
            ->log('users.deleted');

        return redirect()
            ->route('users.index')
            ->with('status', __('users.toasts.deleted', ['name' => $name]));
    }

    private function sendInvitation(User $user, string $role, User $inviter): void
    {
        $token = Str::random(40);

        $invitation = UserInvitation::create([
            'user_id' => $user->getKey(),
            'email' => $user->email,
            'role' => $role,
            'token_hash' => hash('sha256', $token),
            'invited_by' => $inviter->getKey(),
            'expires_at' => now()->addDays((int) config('auth.invitation_ttl_days')),
        ]);

        Mail::to($user->email)->send(new UserInvitationMail(
            $invitation,
            route('invitations.show', $token),
        ));
    }
}
