<?php

namespace App\Policies;

use App\Models\User;

/**
 * Proteksi superadmin terakhir (Section 7): tidak bisa dihapus,
 * dinonaktifkan, atau di-demote — dicek di backend lewat Gate,
 * bukan cuma disembunyikan di UI. Manajemen user penuh di Fase 4.
 */
class UserPolicy
{
    public function delete(User $actor, User $subject): bool
    {
        return ! $subject->isLastSuperadmin();
    }

    /** Penurunan role (demote) — dipakai modul manajemen user Fase 4. */
    public function demote(User $actor, User $subject): bool
    {
        return ! $subject->isLastSuperadmin();
    }
}
