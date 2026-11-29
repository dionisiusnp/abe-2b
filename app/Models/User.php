<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Settings;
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
    'is_active',
    'locale',
    'timezone',
    'help_button_visible',
    'notify_invitation',
    'notify_recommendation',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'two_factor_confirmed_at',
    'last_login_at',
])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Nilai awal kolom yang punya default di database. Eloquent tidak
     * membaca balik nilai default setelah INSERT, jadi tanpa ini model
     * yang baru dibuat punya `is_active = null` sampai di-refresh.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'help_button_visible' => true,
        'notify_invitation' => true,
        'notify_recommendation' => true,
    ];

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
            'is_active' => 'boolean',
            'help_button_visible' => 'boolean',
            'notify_invitation' => 'boolean',
            'notify_recommendation' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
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

    /** @return HasMany<DiagnosisCase, $this> */
    public function cases(): HasMany
    {
        return $this->hasMany(DiagnosisCase::class, 'created_by');
    }

    /** @return HasMany<Recommendation, $this> */
    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class, 'created_by');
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

    /*
    |--------------------------------------------------------------------------
    | Akun & 2FA (Fase 4)
    |--------------------------------------------------------------------------
    */

    /** Zona tampil efektif: pilihan pengguna, lalu zona platform. */
    public function displayTimezone(): string
    {
        return $this->timezone ?: (string) Settings::get('app.display_timezone');
    }

    /** Bahasa efektif pengguna. */
    public function preferredLocale(): string
    {
        return $this->locale ?: (string) Settings::get('app.locale');
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }
}
