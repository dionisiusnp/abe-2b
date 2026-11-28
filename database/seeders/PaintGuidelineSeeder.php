<?php

namespace Database\Seeders;

use App\Models\PaintGuideline;
use App\Models\PaintGuidelineVersion;
use Illuminate\Database\Seeder;

/**
 * Panduan teknis baku (keputusan Fase 2: dua tabel, seeder dulu,
 * CRUD superadmin Fase 4). Idempoten: versi hanya dibuat bila belum ada.
 */
class PaintGuidelineSeeder extends Seeder
{
    /** @var array<int, array<string, string>> */
    private array $guidelines = [
        [
            'slug' => 'peeling-prevention',
            'title_id' => 'Mengatasi & Mencegah Cat Mengelupas',
            'title_en' => 'Fixing and Preventing Peeling Paint',
            'body_id' => "1. Periksa kelembapan dinding — harus di bawah 18% sebelum mengecat.\n"
                ."2. Perbaiki sumber rembes atau kebocoran terlebih dahulu.\n"
                ."3. Kikis area mengelupas sampai permukaan padat, lalu bersihkan debu.\n"
                ."4. Aplikasikan primer sesuai jenis permukaan, tunggu kering total.\n"
                ."5. Aplikasi cat dalam 2 lapis tipis — biarkan kering antar lapisan.\n"
                ."6. Hindari mengecat saat hujan, suhu di bawah 10°C, atau permukaan lembap.",
            'body_en' => "1. Check wall moisture — must be below 18% before painting.\n"
                ."2. Repair any seepage or leakage first.\n"
                ."3. Scrape peeling areas down to a sound surface, then remove dust.\n"
                ."4. Apply primer suited to the surface and let it dry completely.\n"
                ."5. Apply paint in two thin coats — allow drying between coats.\n"
                ."6. Avoid painting during rain, below 10°C, or on a damp surface.",
        ],
        [
            'slug' => 'moisture-mold-control',
            'title_id' => 'Mengontrol Lembap & Jamur pada Dinding',
            'title_en' => 'Controlling Moisture and Mold on Walls',
            'body_id' => "1. Temukan sumber air: pipa bocor, rembes tanah, atau kondensasi.\n"
                ."2. Perbaiki sumber, keringkan dinding minimal 7 hari sebelum cat.\n"
                ."3. Bersihkan jamur dengan larutan anti-jamur, bilas dan keringkan.\n"
                ."4. Gunakan primer + coating anti-jamur pada area rawan.\n"
                ."5. Pastikan ventilasi ruang memadai untuk mengurangi kelembapan.\n"
                ."6. Periksa ulang tiap 6 bulan — jamur cepat kembali bila sumber masih ada.",
            'body_en' => "1. Locate the water source: leaking pipes, ground seepage, or condensation.\n"
                ."2. Fix the source and let the wall dry for at least 7 days before painting.\n"
                ."3. Clean mold with an anti-mold solution, rinse and dry.\n"
                ."4. Use primer plus anti-mold coating on prone areas.\n"
                ."5. Ensure adequate room ventilation to reduce humidity.\n"
                ."6. Re-check every 6 months — mold returns quickly if the source remains.",
        ],
    ];

    public function run(): void
    {
        foreach ($this->guidelines as $data) {
            $guideline = PaintGuideline::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title_id' => $data['title_id'],
                    'title_en' => $data['title_en'],
                    'is_active' => true,
                ],
            );

            PaintGuidelineVersion::firstOrCreate(
                ['paint_guideline_id' => $guideline->id, 'version' => 1],
                [
                    'body_id' => $data['body_id'],
                    'body_en' => $data['body_en'],
                ],
            );
        }
    }
}
