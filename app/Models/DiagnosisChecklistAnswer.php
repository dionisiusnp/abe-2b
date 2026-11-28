<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Jawaban satu item checklist pada satu kasus. */
#[Fillable([
    'diagnosis_case_id',
    'checklist_item_id',
    'value',
    'answered_by',
])]
class DiagnosisChecklistAnswer extends Model
{
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['value' => 'string'];
    }

    /** @return BelongsTo<DiagnosisCase, $this> */
    public function case(): BelongsTo
    {
        return $this->belongsTo(DiagnosisCase::class, 'diagnosis_case_id');
    }

    /** @return BelongsTo<DiagnosisChecklistItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(DiagnosisChecklistItem::class, 'checklist_item_id');
    }

    /** @return BelongsTo<User, $this> */
    public function answeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by');
    }
}
