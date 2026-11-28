<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diagnosis_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paint_guideline_id')->constrained();
            // Snapshot versi panduan yang dipakai saat diajukan — panduan
            // diperbarui kemudian tidak mengubah kasus lama (Section 7).
            $table->foreignId('paint_guideline_version_id')->nullable()
                ->constrained('paint_guideline_versions')->nullOnDelete();
            $table->string('status')->default('draft')->index(); // draft|pending_approval|approved|sent
            $table->json('checklist_snapshot')->nullable(); // gejala + item + jawaban saat diajukan
            $table->text('notes')->nullable();
            $table->text('review_note')->nullable(); // alasan penolakan admin teknis
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendations');
    }
};
