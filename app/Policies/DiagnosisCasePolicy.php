<?php

namespace App\Policies;

use App\Models\DiagnosisCase;
use App\Models\User;

/**
 * Object-level authorization modul diagnosis (Section 8) — defense in
 * depth selain middleware permission pada route.
 *
 * Visibilitas: semua pemilik diagnoses.view melihat semua kasus
 * (riwayat per lokasi dapat dicari). Pengisian & foto: diagnoses.manage.
 */
class DiagnosisCasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('diagnoses.view');
    }

    public function view(User $user, DiagnosisCase $case): bool
    {
        return $user->can('diagnoses.view');
    }

    public function create(User $user): bool
    {
        return $user->can('diagnoses.manage');
    }

    public function update(User $user, DiagnosisCase $case): bool
    {
        return $user->can('diagnoses.manage');
    }

    /**
     * Boleh mengubah isi kasus (checklist dan foto). Dipakai view untuk
     * menentukan apakah kontrol checklist diaktifkan; otorisasi sebenarnya
     * tetap di `saveChecklist`/`managePhotos`.
     */
    public function manage(User $user, DiagnosisCase $case): bool
    {
        return $this->update($user, $case);
    }

    /** Simpan jawaban checklist — terkunci saat rekomendasi diajukan. */
    public function saveChecklist(User $user, DiagnosisCase $case): bool
    {
        return $user->can('diagnoses.manage') && $case->checklistEditable();
    }

    /** Tambah/hapus foto — terkunci saat rekomendasi diajukan. */
    public function managePhotos(User $user, DiagnosisCase $case): bool
    {
        return $user->can('diagnoses.manage') && $case->checklistEditable();
    }
}
