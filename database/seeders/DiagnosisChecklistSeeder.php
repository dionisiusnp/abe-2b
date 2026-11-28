<?php

namespace Database\Seeders;

use App\Models\DiagnosisChecklistItem;
use Illuminate\Database\Seeder;

/**
 * Master checklist baku per gejala (keputusan Fase 2: master baku +
 * jawaban per kasus). Idempoten: dijalankan ulang tidak menggandakan baris;
 * perubahan urutan/label diterapkan lewat update.
 */
class DiagnosisChecklistSeeder extends Seeder
{
    /**
     * Gejala => daftar [label_id, label_en] sesuai urutan tampil.
     *
     * @var array<string, array<int, array{0: string, 1: string}>>
     */
    private array $items = [
        'peeling' => [
            ['Kelembapan dinding diperiksa (maks. 18%)', 'Wall moisture checked (max 18%)'],
            ['Cat lama dikikis sampai permukaan padat', 'Old paint scraped to a sound surface'],
            ['Primer sesuai jenis permukaan dipakai', 'Surface-appropriate primer used'],
            ['Lapisan cat tidak terlalu tebal', 'Paint coats not too thick'],
        ],
        'cracking' => [
            ['Kedalaman retak diperiksa sampai lapisan dasar', 'Crack depth checked down to substrate'],
            ['Sambungan dinding diberi sealant', 'Wall joints sealed'],
            ['Elastisitas cat sesuai kondisi eksterior', 'Paint elasticity suits exterior conditions'],
            ['Waktu kering antar lapisan cukup', 'Intercoat drying time sufficient'],
        ],
        'fading' => [
            ['Kode warna tahan UV dipilih', 'UV-stable colour code selected'],
            ['Jumlah lapisan sesuai anjuran produsen', 'Coat count per manufacturer guidance'],
            ['Topcoat sesuai spek ketahanan UV', 'Topcoat per UV durability spec'],
            ['Permukaan sudah stabil sebelum mengecat', 'Surface stabilised before painting'],
        ],
        'chalking' => [
            ['Rasio binder:pigment sesuai', 'Binder to pigment ratio correct'],
            ['Cat lama tidak menggumpal', 'No clumped old paint'],
            ['Aplikasi di luar suhu ekstrem', 'Applied outside extreme temperatures'],
            ['Topcoat anti-chalking dipakai', 'Anti-chalking topcoat used'],
        ],
        'bubbling' => [
            ['Permukaan kering sebelum aplikasi cat', 'Surface dry before paint application'],
            ['Tidak mengecat saat hujan atau lembap', 'No painting during rain or high humidity'],
            ['Primer poros dipakai pada beton', 'Porous primer used on concrete'],
            ['Gelembung dikikis dan diamkan sebelum lapis ulang', 'Bubbles scraped and settled before recoat'],
        ],
        'wrinkling' => [
            ['Lapisan bawah sudah kering total', 'Undercoat fully dried'],
            ['Cat diaduk rata sebelum aplikasi', 'Paint stirred evenly before application'],
            ['Suhu & sirkulasi udara memadai', 'Temperature and airflow adequate'],
            ['Lapisan tidak diaplikasi terlalu tebal', 'Coats not applied too thick'],
        ],
        'mold' => [
            ['Sumber rembes diperbaiki', 'Seepage source repaired'],
            ['Jamur dibersihkan sebelum mengecat', 'Mold removed before painting'],
            ['Coating anti-jamur dipakai', 'Anti-mold coating used'],
            ['Ventilasi ruang memadai', 'Room ventilation adequate'],
        ],
        'stain' => [
            ['Jenis noda diidentifikasi', 'Stain type identified'],
            ['Stain-blocker primer dipakai', 'Stain-blocker primer used'],
            ['Area dibersihkan dan dikeringkan', 'Area cleaned and dried'],
            ['Lapisan penutup sesuai jenis noda', 'Seal coat suits the stain type'],
        ],
    ];

    public function run(): void
    {
        foreach ($this->items as $symptom => $labels) {
            foreach ($labels as $index => [$labelId, $labelEn]) {
                DiagnosisChecklistItem::updateOrCreate(
                    ['symptom' => $symptom, 'label_id' => $labelId],
                    [
                        'label_en' => $labelEn,
                        'sort_order' => $index + 1,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
