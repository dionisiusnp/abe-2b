<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Pengaturan LLM global (Fase 3, Section 3.3)
|--------------------------------------------------------------------------
|
| Project `single` → satu baris global, tidak ada baris per tenant.
| `mode` tetap ada di skema supaya struktur siap menerima nilai lain,
| tetapi UI hanya mengizinkan `cloud` (shared hosting tidak menjalankan
| LLM lokal). `api_key` disimpan terenkripsi lewat cast `encrypted`.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('llm_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->default('openai');
            $table->string('mode')->default('cloud');
            $table->text('api_key')->nullable();
            $table->string('base_url')->nullable();
            $table->string('model_name')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('last_tested_at')->nullable();
            $table->boolean('last_test_ok')->nullable();
            $table->text('last_test_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('llm_settings');
    }
};
