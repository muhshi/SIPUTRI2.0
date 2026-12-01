<?php

namespace App\Services;

use Carbon\Carbon;

class IndonesianHolidayService
{
    /**
     * Cek apakah tanggal tertentu termasuk Hari Libur Nasional (dan opsional Cuti Bersama).
     */
    public function isHoliday(Carbon|string $date, bool $includeCutiBersama = true): bool
    {
        return $this->getHolidayInfo($date, $includeCutiBersama) !== null;
    }

    /**
     * Ambil nama hari libur nasional/cuti bersama jika ada.
     */
    public function getHolidayName(Carbon|string $date, bool $includeCutiBersama = true): ?string
    {
        return $this->getHolidayInfo($date, $includeCutiBersama)['name'] ?? null;
    }

    /**
     * Ambil detail info libur ('name', 'type') atau null bila hari kerja biasa.
     */
    public function getHolidayInfo(Carbon|string $date, bool $includeCutiBersama = true): ?array
    {
        $carbon = $date instanceof Carbon ? $date->copy() : Carbon::parse($date);
        $ymd = $carbon->format('Y-m-d');
        $md = $carbon->format('m-d');

        $national = config('holidays.national_holidays', []);
        if (isset($national[$ymd])) {
            return [
                'date' => $ymd,
                'name' => $national[$ymd],
                'type' => 'libur_nasional',
            ];
        }

        if ($includeCutiBersama) {
            $cuti = config('holidays.cuti_bersama', []);
            if (isset($cuti[$ymd])) {
                return [
                    'date' => $ymd,
                    'name' => $cuti[$ymd],
                    'type' => 'cuti_bersama',
                ];
            }
        }

        $fixed = config('holidays.fixed_annual', []);
        if (isset($fixed[$md])) {
            return [
                'date' => $ymd,
                'name' => $fixed[$md],
                'type' => 'libur_nasional',
            ];
        }

        return null;
    }

    /**
     * Ambil seluruh hari libur dalam satu bulan [ 'Y-m-d' => ['date', 'name', 'type'] ].
     */
    public function getHolidaysForMonth(int $year, int $month, bool $includeCutiBersama = true): array
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();
        $result = [];

        for ($cursor = $start->copy(); $cursor <= $end; $cursor->addDay()) {
            $info = $this->getHolidayInfo($cursor, $includeCutiBersama);
            if ($info !== null) {
                $result[$info['date']] = $info;
            }
        }

        return $result;
    }
}
