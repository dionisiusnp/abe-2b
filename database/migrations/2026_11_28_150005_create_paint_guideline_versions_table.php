<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paint_guideline_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paint_guideline_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->text('body_id');
            $table->text('body_en');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['paint_guideline_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paint_guideline_versions');
    }
};
