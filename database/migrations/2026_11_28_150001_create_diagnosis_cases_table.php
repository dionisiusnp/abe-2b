<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnosis_cases', function (Blueprint $table) {
            $table->id();
            $table->string('location');
            $table->json('symptoms'); // array kunci gejala — gejala ganda (Section 7)
            $table->string('status')->default('open')->index();
            $table->string('contractor_phone')->nullable(); // nomor WA tukang
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnosis_cases');
    }
};
