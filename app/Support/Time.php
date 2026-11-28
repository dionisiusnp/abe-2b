<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Waktu disimpan dalam UTC (Section 14.9) dan hanya ditampilkan dalam
 * zona display aplikasi — tidak pernah dikonversi sebelum disimpan.
 */
final class Time
{
    /** Format tampilan seragam: "28 Nov 2026, 16:23" (locale aplikasi). */
    public static function display(?\DateTimeInterface $dateTime): string
    {
        if ($dateTime === null) {
            return '—';
        }

        $carbon = $dateTime instanceof Carbon ? $dateTime->copy() : Carbon::instance($dateTime);

        return $carbon
            ->setTimezone(config('app.display_timezone', 'Asia/Jakarta'))
            ->locale(app()->getLocale())
            ->isoFormat('DD MMM YYYY, HH:mm');
    }
}
