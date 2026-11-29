<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Rekomendasi sistem cat untuk satu kasus.
 * Alur status: draft → pending_approval → approved → sent.
 * Setiap perubahan status tercatat di activity log (Section 8/15).
 */
#[Fillable([
    'diagnosis_case_id',
    'paint_guideline_id',
    'paint_guideline_version_id',
    'status',
    'source',
    'checklist_snapshot',
    'notes',
    'review_note',
    'created_by',
    'approved_by',
    'approved_at',
    'sent_by',
    'sent_at',
])]
class Recommendation extends Model
{
    use LogsActivity, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING = 'pending_approval';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_SENT = 'sent';

    /** Asal rekomendasi: dipilih manual atau diusulkan AI (Fase 3). */
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_AI = 'ai';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'checklist_snapshot' => 'array',
            'approved_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'paint_guideline_version_id', 'source'])
            ->logOnlyDirty();
    }

    /** @return BelongsTo<DiagnosisCase, $this> */
    public function case(): BelongsTo
    {
        return $this->belongsTo(DiagnosisCase::class, 'diagnosis_case_id');
    }

    /** @return BelongsTo<PaintGuideline, $this> */
    public function guideline(): BelongsTo
    {
        return $this->belongsTo(PaintGuideline::class, 'paint_guideline_id');
    }

    /** @return BelongsTo<PaintGuidelineVersion, $this> */
    public function guidelineVersion(): BelongsTo
    {
        return $this->belongsTo(PaintGuidelineVersion::class, 'paint_guideline_version_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
