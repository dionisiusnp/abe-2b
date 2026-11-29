<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/** Satu baris pengaturan global (Fase 4). Akses lewat App\Support\Settings. */
#[Fillable(['key', 'value', 'type'])]
class Setting extends Model
{
    /** Nilai sudah dikonversi sesuai tipe. */
    public function typedValue(): mixed
    {
        return match ($this->type) {
            'bool' => (bool) $this->value,
            'int' => (int) $this->value,
            'json' => json_decode((string) $this->value, true),
            'secret' => $this->secretValue(),
            default => $this->value,
        };
    }

    /**
     * Nilai rahasia terdekripsi. APP_KEY berubah → null, bukan error 500
     * (Section 10.3), sehingga halaman settings minta isi ulang.
     */
    private function secretValue(): ?string
    {
        if ($this->value === null || $this->value === '') {
            return null;
        }

        try {
            return Crypt::decryptString($this->value);
        } catch (\Throwable) {
            return null;
        }
    }
}
