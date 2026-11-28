<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnosis_checklist_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diagnosis_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('checklist_item_id')->constrained('diagnosis_checklist_items')->cascadeOnDelete();
            $table->string('value', 8); // yes | no | na
            $table->foreignId('answered_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            // Nama eksplisit: nama otomatis melebihi 64 karakter (batas MySQL).
            $table->unique(['diagnosis_case_id', 'checklist_item_id'], 'dcc_answers_case_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnosis_checklist_answers');
    }
};
