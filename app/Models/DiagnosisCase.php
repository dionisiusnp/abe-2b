<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Kasus diagnosis di lapangan: lokasi, satu atau lebih gejala,
 * nomor WA tukang, foto (MediaLibrary), dan checklist jawaban.
 */
#[Fillable([
    'location',
    'symptoms',
    'status',
    'contractor_phone',
    'created_by',
])]
class DiagnosisCase extends Model implements HasMedia
{
    use InteractsWithMedia, SoftDeletes;

    public const STATUS_OPEN = 'open';

    public const STATUS_COMPLETED = 'completed';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'symptoms' => 'array',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(config('cases.photo_collection', 'photos'));
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<DiagnosisChecklistAnswer, $this> */
    public function checklistAnswers(): HasMany
    {
        return $this->hasMany(DiagnosisChecklistAnswer::class);
    }

    /** @return HasMany<Recommendation, $this> */
    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    /** @return HasOne<Recommendation, $this> */
    public function latestRecommendation(): HasOne
    {
        return $this->hasOne(Recommendation::class)->latestOfMany();
    }

    /**
     * Checklist hanya boleh diubah selama rekomendasi terakhir masih draft
     * (atau belum ada) — begitu diajukan, jawaban terkunci sampai ditolak.
     */
    public function checklistEditable(): bool
    {
        $latest = $this->latestRecommendation;

        return $latest === null || $latest->status === Recommendation::STATUS_DRAFT;
    }

    /** Item checklist aktif untuk gejala yang dipilih kasus ini. */
    public function checklistItems()
    {
        return DiagnosisChecklistItem::query()
            ->active()
            ->whereIn('symptom', $this->symptoms ?? [])
            ->orderBy('symptom')
            ->orderBy('sort_order')
            ->get()
            ->sortBy(fn (DiagnosisChecklistItem $item) => array_search($item->symptom, $this->symptoms ?? [], true))
            ->values();
    }

    /** @return Builder<DiagnosisCase> */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if ($term === null || trim($term) === '') {
            return $query;
        }

        return $query->where('location', 'like', '%'.trim($term).'%');
    }
}
