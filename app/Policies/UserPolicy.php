<?php

namespace App\Policies;

use App\Models\User;

/**
 * Proteksi superadmin terakhir (Section 7): tidak bisa dihapus,
 * dinonaktifkan, atau di-demote — dicek di backend lewat policy,
 * bukan cuma disembunyikan di UI.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('users.manage');
    }

    public function view(User $actor, User $subject): bool
    {
        return $actor->can('users.manage');
    }

    public function update(User $actor, User $subject): bool
    {
        return $actor->can('users.manage');
    }

    public function delete(User $actor, User $subject): bool
    {
        // Akun sendiri boleh dihapus (dengan konfirmasi password), kecuali
        // superadmin terakhir. Menghapus akun lain butuh users.manage.
        if ($actor->getKey() === $subject->getKey()) {
            return ! $subject->isLastSuperadmin();
        }

        return $actor->can('users.manage') && ! $subject->isLastSuperadmin();
    }

    /** Penurunan role (demote) — superadmin terakhir tidak bisa diturunkan. */
    public function demote(User $actor, User $subject): bool
    {
        return $actor->can('users.manage') && ! $subject->isLastSuperadmin();
    }

    /** Menonaktifkan akun — superadmin terakhir tetap boleh aktif. */
    public function deactivate(User $actor, User $subject): bool
    {
        return $actor->can('users.manage') && ! $subject->isLastSuperadmin();
    }
}
