<?php

namespace App\Services\Llm;

use App\Models\LlmSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Klien chat completion untuk endpoint OpenAI-compatible (Fase 3).
 *
 * Satu driver saja: `POST {base_url}/chat/completions` dengan bearer token.
 * Berlaku untuk OpenAI, OpenRouter, Groq, dan gateway sejenis. Timeout
 * eksplisit supaya request tidak menggantung di shared hosting.
 */
class LlmClient
{
    /** Kirim percakapan dan kembalikan teks jawaban mentah model. */
    public function chat(LlmSetting $setting, array $messages): string
    {
        $key = $setting->apiKeyOrNull();

        if ($key === null) {
            throw new LlmException(LlmException::MISSING_KEY);
        }

        if (! array_key_exists((string) $setting->provider, config('llm.drivers'))) {
            throw new LlmException(LlmException::UNSUPPORTED_PROVIDER);
        }

        $payload = [
            'model' => $setting->model_name,
            'messages' => $messages,
            'temperature' => (float) config('llm.temperature'),
            'max_tokens' => (int) config('llm.max_tokens'),
        ];

        try {
            $response = Http::withToken($key)
                ->acceptJson()
                ->timeout((int) config('llm.timeout'))
                ->connectTimeout((int) config('llm.connect_timeout'))
                ->post($this->endpoint($setting), $payload);
        } catch (ConnectionException $exception) {
            // Guzzle membedakan timeout dari kegagalan jaringan lewat pesan;
            // keduanya diperlakukan sebagai "tidak terjangkau" oleh UI.
            $reason = str_contains(mb_strtolower($exception->getMessage()), 'timed out')
                ? LlmException::TIMEOUT
                : LlmException::UNREACHABLE;

            throw new LlmException($reason, $exception->getMessage());
        }

        if ($response->status() === 401 || $response->status() === 403) {
            throw new LlmException(LlmException::INVALID_KEY, $response->body());
        }

        if ($response->status() === 429) {
            throw new LlmException(LlmException::RATE_LIMITED, $response->body());
        }

        if ($response->failed()) {
            throw new LlmException(LlmException::UNREACHABLE, $response->body());
        }

        $content = data_get($response->json(), 'choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new LlmException(LlmException::INVALID_RESPONSE);
        }

        return $content;
    }

    /** Uji koneksi: panggilan kecil yang murah, tanpa data kasus. */
    public function ping(LlmSetting $setting): void
    {
        $this->chat($setting, [
            ['role' => 'system', 'content' => 'Balas satu kata: OK'],
            ['role' => 'user', 'content' => 'ping'],
        ]);
    }

    private function endpoint(LlmSetting $setting): string
    {
        $base = rtrim((string) ($setting->base_url ?: config('llm.defaults.base_url')), '/');

        return $base.'/chat/completions';
    }
}
