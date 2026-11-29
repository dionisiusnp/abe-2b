<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom akun (Fase 4): status aktif, preferensi, dan 2FA TOTP.
 * `two_factor_secret` disimpan terenkripsi lewat cast di model User.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('email_verified_at');
            $table->string('locale', 5)->nullable()->after('is_active');
            $table->string('timezone', 64)->nullable()->after('locale');
            $table->boolean('help_button_visible')->default(true)->after('timezone');
            $table->boolean('notify_invitation')->default(true)->after('help_button_visible');
            $table->boolean('notify_recommendation')->default(true)->after('notify_invitation');
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'is_active',
                'locale',
                'timezone',
                'help_button_visible',
                'notify_invitation',
                'notify_recommendation',
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
                'last_login_at',
            ]);
        });
    }
};
