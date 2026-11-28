<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'name',
    'email',
    'password',
    'must_change_password',
    'terms_accepted_at',
    'terms_version',
    'email_verified_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'terms_accepted_at' => 'datetime',
        ];
    }

    /** @return HasMany<UserInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(UserInvitation::class);
    }

    /**
     * Undangan yang masih berlaku untuk akun ini (belum diterima).
     *
     * @return HasMany<UserInvitation, $this>
     */
    public function pendingInvitations(): HasMany
    {
        return $this->invitations()->whereNull('accepted_at');
    }

    /**
     * Superadmin terakhir tidak boleh dihapus, dinonaktifkan, atau di-demote
     * (Section 7) — dicek di backend lewat UserPolicy, bukan hanya di UI.
     */
    public function isLastSuperadmin(): bool
    {
        if (! $this->hasRole('superadmin')) {
            return false;
        }

        return ! static::role('superadmin')
            ->where('id', '!=', $this->getKey())
            ->exists();
    }

    /**
     * Persetujuan syarat sudah sesuai versi hukum yang berlaku.
     */
    public function hasAcceptedCurrentTerms(): bool
    {
        return $this->terms_accepted_at !== null
            && $this->terms_version === (string) config('legal.version');
    }

    /**
     * Layar persetujuan/ganti password pertama belum dilewati.
     */
    public function mustCompleteFirstLogin(): bool
    {
        return $this->must_change_password || ! $this->hasAcceptedCurrentTerms();
    }
}
