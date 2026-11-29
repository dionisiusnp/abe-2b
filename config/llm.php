<?php

/*
|--------------------------------------------------------------------------
| Opsi AI (Fase 3, Section 3.3 dan 15)
|--------------------------------------------------------------------------
|
| Fitur ini lapisan tambahan, nonaktif secara default. Bila LLM tidak
| dikonfigurasi, tidak terjangkau, atau gagal, seluruh fitur inti
| (checklist manual + rekomendasi manual) tetap berjalan.
|
*/

return [

    // Provider yang dikenali driver OpenAI-compatible. `provider` di database
    // tetap string bebas supaya bisa ditambah tanpa mengubah skema.
    'drivers' => [
        'openai' => 'openai',
        'openai-compatible' => 'openai',
        'openrouter' => 'openai',
        'groq' => 'openai',
    ],

    // Label yang ditampilkan di halaman settings (kunci = nilai provider).
    'provider_labels' => [
        'openai' => 'OpenAI',
        'openai-compatible' => 'Custom endpoint (OpenAI-compatible)',
        'openrouter' => 'OpenRouter',
        'groq' => 'Groq',
    ],

    'defaults' => [
        'provider' => 'openai',
        'base_url' => 'https://api.openai.com/v1',
        'model_name' => 'gpt-4o-mini',
    ],

    // Timeout eksplisit: request tidak boleh menggantung (Section 3.3).
    'timeout' => (int) env('LLM_TIMEOUT', 30),
    'connect_timeout' => (int) env('LLM_CONNECT_TIMEOUT', 10),

    // Batas keluaran supaya biaya token tetap wajar.
    'max_tokens' => (int) env('LLM_MAX_TOKENS', 900),
    'temperature' => 0.2,

    // Foto yang dikirim ke LLM: maksimal 3, diperkecil ke lebar ini (px).
    'max_photos' => 3,
    'thumbnail_width' => 1024,
    'thumbnail_quality' => 75,

    // Batas panjang catatan yang diterima dari model (sama dengan validasi).
    'max_notes_length' => 2000,

];
