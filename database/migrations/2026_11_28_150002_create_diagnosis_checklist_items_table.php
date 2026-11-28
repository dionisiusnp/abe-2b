<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnosis_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->string('symptom')->index(); // kunci dari config('cases.symptoms')
            $table->string('label_id'); // teks master (bukan bahasa runtime)
            $table->string('label_en');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnosis_checklist_items');
    }
};
