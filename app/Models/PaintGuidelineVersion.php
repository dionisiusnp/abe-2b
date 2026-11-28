<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Versi konten panduan. Nomor urut menaik; rekomendasi menyimpan
 * referensi ke versi yang dipakai supaya perubahan panduan tidak
 * mengubah kasus lama (snapshot, Section 7).
 */
#[Fillable([
    'paint_guideline_id',
    'version',
    'body_id',
    'body_en',
])]
class PaintGuidelineVersion extends Model
{
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    /** @return BelongsTo<PaintGuideline, $this> */
    public function guideline(): BelongsTo
    {
        return $this->belongsTo(PaintGuideline::class, 'paint_guideline_id');
    }

    /** Isi panduan sesuai bahasa aktif. */
    public function body(): string
    {
        return app()->getLocale() === 'en' ? $this->body_en : $this->body_id;
    }
}
