<?php

namespace App\Policies;

use App\Models\Recommendation;
use App\Models\User;

/**
 * Approval gate rekomendasi (Section 8): admin teknis approve,
 * pengiriman ke tukang hanya setelah approved — dicek di server,
 * bukan cuma tombol nonaktif di UI (Negative Fase 2).
 */
class RecommendationPolicy
{
    public function view(User $user, Recommendation $recommendation): bool
    {
        return $user->can('diagnoses.view');
    }

    public function create(User $user): bool
    {
        return $user->can('diagnoses.manage');
    }

    /** Ubah draft — setelah diajukan terkunci sampai ditolak. */
    public function update(User $user, Recommendation $recommendation): bool
    {
        return $user->can('diagnoses.manage')
            && $recommendation->status === Recommendation::STATUS_DRAFT;
    }

    public function submit(User $user, Recommendation $recommendation): bool
    {
        return $user->can('diagnoses.manage')
            && $recommendation->status === Recommendation::STATUS_DRAFT;
    }

    public function approve(User $user, Recommendation $recommendation): bool
    {
        return $user->can('diagnoses.approve')
            && $recommendation->status === Recommendation::STATUS_PENDING;
    }

    public function reject(User $user, Recommendation $recommendation): bool
    {
        return $user->can('diagnoses.approve')
            && $recommendation->status === Recommendation::STATUS_PENDING;
    }

    /** Tandai terkirim — hanya setelah approved; admin teknis juga boleh. */
    public function send(User $user, Recommendation $recommendation): bool
    {
        $staff = $user->can('diagnoses.manage') || $user->can('diagnoses.approve');

        return $staff && $recommendation->status === Recommendation::STATUS_APPROVED;
    }

    /** Unduh PDF — sama seperti aksi pascapersetujuan. */
    public function pdf(User $user, Recommendation $recommendation): bool
    {
        return $user->can('diagnoses.view')
            && in_array($recommendation->status, [
                Recommendation::STATUS_APPROVED,
                Recommendation::STATUS_SENT,
            ], true);
    }
}
