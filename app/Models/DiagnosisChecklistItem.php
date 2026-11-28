<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Master item checklist per gejala — dikelola superadmin (Fase 4).
 * Teks disimpan ganda (id/en) karena item adalah data, bukan kunci bahasa.
 */
#[Fillable([
    'symptom',
    'label_id',
    'label_en',
    'sort_order',
    'is_active',
])]
class DiagnosisChecklistItem extends Model
{
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return Builder<DiagnosisChecklistItem> */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** @return HasMany<DiagnosisChecklistAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(DiagnosisChecklistAnswer::class);
    }

    /** Label sesuai bahasa aktif. */
    public function label(): string
    {
        return app()->getLocale() === 'en' ? $this->label_en : $this->label_id;
    }
}
