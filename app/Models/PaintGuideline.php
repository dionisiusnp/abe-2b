<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Panduan teknis pencegahan/perbaikan cat — direkomendasikan manual. */
#[Fillable([
    'slug',
    'title_id',
    'title_en',
    'is_active',
])]
class PaintGuideline extends Model
{
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<PaintGuidelineVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(PaintGuidelineVersion::class)->orderByDesc('version');
    }

    /** @return HasOne<PaintGuidelineVersion, $this> */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(PaintGuidelineVersion::class)->latestOfMany('version');
    }

    /** @return Builder<PaintGuideline> */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Judul sesuai bahasa aktif. */
    public function title(): string
    {
        return app()->getLocale() === 'en' ? $this->title_en : $this->title_id;
    }
}
