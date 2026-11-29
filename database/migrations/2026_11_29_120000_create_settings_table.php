<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Pengaturan global (Fase 4, Section 3.1)
|--------------------------------------------------------------------------
|
| Tabel key-value sederhana. Tipe nilai menentukan cara baca/tulis:
| `string`, `bool`, `int`, `json`. Project `single` → tidak ada baris tenant.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type', 16)->default('string');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
