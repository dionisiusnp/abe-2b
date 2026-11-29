<?php

namespace App\Services\Llm;

use App\Models\DiagnosisCase;
use App\Models\LlmSetting;
use App\Models\PaintGuideline;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Usulan rekomendasi dari LLM (Fase 3, Section 15 "Opsi AI").
 *
 * Masukan: foto kasus (thumbnail), gejala, dan jawaban checklist.
 * Keluaran: pilihan panduan + catatan berbahasa aktif. Hasilnya hanya
 * usulan; pemanggil menyimpannya sebagai draft dan gate approve Fase 2
 * tetap berlaku.
 */
class LlmSuggestionService
{
    public function __construct(private readonly LlmClient $client) {}

    /**
     * @return array{guideline: PaintGuideline, notes: string, reason: string}
     *
     * @throws LlmException
     */
    public function suggest(LlmSetting $setting, DiagnosisCase $case): array
    {
        if (! $setting->isAvailable()) {
            throw new LlmException($setting->unavailableReason() ?? LlmException::MISSING_KEY);
        }

        $guidelines = PaintGuideline::query()->active()->orderBy('title_id')->get();

        if ($guidelines->isEmpty()) {
            throw new LlmException(LlmException::NO_GUIDELINE);
        }

        $response = $this->client->chat($setting, $this->messages($case, $guidelines));

        return $this->parse($response, $guidelines);
    }

    /**
     * @param  Collection<int, PaintGuideline>  $guidelines
     * @return array<int, array<string, mixed>>
     */
    private function messages(DiagnosisCase $case, $guidelines): array
    {
        $catalogue = $guidelines
            ->map(fn (PaintGuideline $guideline) => sprintf(
                '- %s: %s',
                $guideline->slug,
                app()->getLocale() === 'en' ? $guideline->title_en : $guideline->title_id,
            ))
            ->implode("\n");

        $answers = $case->checklistAnswers()->pluck('value', 'checklist_item_id');

        $answersText = $case->checklistItems()
            ->map(fn ($item) => sprintf(
                '- %s: %s',
                $item->label(),
                __('cases.answers.'.($answers[$item->id] ?? 'na')),
            ))
            ->implode("\n");

        $symptoms = collect($case->symptoms ?? [])
            ->map(fn (string $symptom) => __('cases.symptoms.'.$symptom))
            ->implode(', ');

        $language = app()->getLocale() === 'en' ? 'English' : 'Bahasa Indonesia';

        $system = <<<PROMPT
        Anda asisten teknis untuk inspektur cat bangunan di Indonesia.
        Tugas: pilih SATU panduan teknis paling relevan dari daftar, lalu tulis catatan singkat untuk tukang.
        Aturan:
        - Hanya pilih slug dari daftar. Jangan mengarang slug baru.
        - Catatan maksimal 600 karakter, bahasa {$language}, kalimat aktif, langkah konkret.
        - Jangan menyebut merek produk yang tidak ada di panduan.
        - Balas HANYA JSON valid: {"guideline_slug": "...", "notes": "...", "reason": "..."}
        Daftar panduan:
        {$catalogue}
        PROMPT;

        $text = "Lokasi: {$case->location}\nGejala: {$symptoms}\nJawaban checklist:\n{$answersText}";
        $images = $this->images($case);

        $userContent = [['type' => 'text', 'text' => $text]];

        foreach ($images as $image) {
            $userContent[] = ['type' => 'image_url', 'image_url' => ['url' => $image]];
        }

        return [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $userContent],
        ];
    }

    /**
     * Thumbnail base64 dari maksimal N foto pertama. Foto dilewati bila
     * GD tidak tersedia atau berkas tidak terbaca — analisis tetap jalan
     * memakai teks.
     *
     * @return array<int, string>
     */
    private function images(DiagnosisCase $case): array
    {
        if (! function_exists('imagecreatefromstring')) {
            return [];
        }

        $media = $case->getMedia(config('cases.photo_collection'))
            ->take((int) config('llm.max_photos'));

        $encoded = [];

        foreach ($media as $photo) {
            try {
                $path = $photo->getPath();
                $raw = is_file($path) ? file_get_contents($path) : false;
            } catch (\Throwable) {
                continue;
            }

            if ($raw === false) {
                continue;
            }

            $data = $this->thumbnail($raw);

            if ($data !== null) {
                $encoded[] = 'data:image/jpeg;base64,'.base64_encode($data);
            }
        }

        return $encoded;
    }

    /** Perkecil ke lebar maksimal agar hemat token dan memori. */
    private function thumbnail(string $raw): ?string
    {
        $source = @imagecreatefromstring($raw);

        if ($source === false) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $targetWidth = min($width, (int) config('llm.thumbnail_width'));

        if ($targetWidth < 1 || $height < 1) {
            imagedestroy($source);

            return null;
        }

        $targetHeight = max(1, (int) round($height * ($targetWidth / $width)));
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        imagejpeg($canvas, null, (int) config('llm.thumbnail_quality'));
        $output = ob_get_clean();

        imagedestroy($canvas);
        imagedestroy($source);

        return is_string($output) && $output !== '' ? $output : null;
    }

    /**
     * @param  Collection<int, PaintGuideline>  $guidelines
     * @return array{guideline: PaintGuideline, notes: string, reason: string}
     */
    private function parse(string $response, $guidelines): array
    {
        $json = $this->extractJson($response);

        if ($json === null) {
            Log::warning('LLM mengembalikan respons yang tidak bisa diparse.', ['response' => Str::limit($response, 500)]);

            throw new LlmException(LlmException::INVALID_RESPONSE);
        }

        $slug = (string) ($json['guideline_slug'] ?? '');
        $guideline = $guidelines->firstWhere('slug', $slug);

        // Model kadang mengarang slug; jatuh ke panduan pertama yang aktif
        // supaya inspector tetap dapat draft, bukan error.
        if ($guideline === null) {
            $guideline = $guidelines->first();
        }

        $notes = trim((string) ($json['notes'] ?? ''));
        $notes = Str::limit($notes, (int) config('llm.max_notes_length'));

        if ($notes === '') {
            $notes = (string) ($json['reason'] ?? '');
        }

        return [
            'guideline' => $guideline,
            'notes' => $notes,
            'reason' => trim((string) ($json['reason'] ?? '')),
        ];
    }

    /** @return array<string, mixed>|null */
    private function extractJson(string $response): ?array
    {
        $json = json_decode($response, true);

        if (is_array($json)) {
            return $json;
        }

        // Model kadang membungkus JSON dengan pagar kode markdown.
        if (preg_match('/\{.*\}/s', $response, $matches) === 1) {
            $json = json_decode($matches[0], true);

            return is_array($json) ? $json : null;
        }

        return null;
    }
}
