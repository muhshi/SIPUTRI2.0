<?php

namespace App\Services;

use App\Models\HariLibur;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class IndonesianHolidayService
{
    /**
     * Cache in-memory per request agar pembacaan berulang tetap cepat.
     *
     * @var array<string, array>|null
     */
    protected ?array $customHolidaysCache = null;

    public function flushCache(): void
    {
        $this->customHolidaysCache = null;
    }

    /**
     * Ambil seluruh hari libur kustom dari database (WFH, kegiatan kantor, libur tambahan).
     *
     * @return array<string, array{date: string, name: string, type: string, is_custom: bool, id: int, keterangan: ?string}>
     */
    protected function getCustomHolidays(): array
    {
        if ($this->customHolidaysCache !== null) {
            return $this->customHolidaysCache;
        }

        $items = [];
        try {
            if (Schema::hasTable('hari_liburs')) {
                foreach (HariLibur::orderBy('tanggal')->get() as $libur) {
                    $ymd = Carbon::parse($libur->tanggal)->format('Y-m-d');
                    $items[$ymd] = [
                        'id' => $libur->id,
                        'date' => $ymd,
                        'name' => $libur->nama_libur,
                        'type' => $libur->jenis ?: 'wfh',
                        'keterangan' => $libur->keterangan,
                        'is_custom' => true,
                    ];
                }
            }
        } catch (\Throwable) {
            // Abaikan bila tabel belum siap saat bootstrap/migrasi awal
        }

        return $this->customHolidaysCache = $items;
    }

    /**
     * Cek apakah tanggal tertentu termasuk Hari Libur (Nasional, Cuti Bersama, atau Custom WFH/Kegiatan).
     */
    public function isHoliday(Carbon|string $date, bool $includeCutiBersama = true): bool
    {
        return $this->getHolidayInfo($date, $includeCutiBersama) !== null;
    }

    /**
     * Ambil nama hari libur jika ada.
     */
    public function getHolidayName(Carbon|string $date, bool $includeCutiBersama = true): ?string
    {
        return $this->getHolidayInfo($date, $includeCutiBersama)['name'] ?? null;
    }

    /**
     * Ambil detail info libur ('date', 'name', 'type', 'is_custom') atau null bila hari kerja biasa.
     */
    public function getHolidayInfo(Carbon|string $date, bool $includeCutiBersama = true): ?array
    {
        $carbon = $date instanceof Carbon ? $date->copy() : Carbon::parse($date);
        $ymd = $carbon->format('Y-m-d');
        $md = $carbon->format('m-d');

        // 1. Cek libur kustom (WFH / Kegiatan Kantor / Penyesuaian) dari DB terlebih dahulu
        $custom = $this->getCustomHolidays();
        if (isset($custom[$ymd])) {
            return $custom[$ymd];
        }

        // 2. Cek Hari Libur Nasional resmi
        $national = config('holidays.national_holidays', []);
        if (isset($national[$ymd])) {
            return [
                'date' => $ymd,
                'name' => $national[$ymd],
                'type' => 'libur_nasional',
                'is_custom' => false,
            ];
        }

        // 3. Cek Cuti Bersama resmi
        if ($includeCutiBersama) {
            $cuti = config('holidays.cuti_bersama', []);
            if (isset($cuti[$ymd])) {
                return [
                    'date' => $ymd,
                    'name' => $cuti[$ymd],
                    'type' => 'cuti_bersama',
                    'is_custom' => false,
                ];
            }
        }

        // 4. Fallback tanggal libur tetap tahunan
        $fixed = config('holidays.fixed_annual', []);
        if (isset($fixed[$md])) {
            return [
                'date' => $ymd,
                'name' => $fixed[$md],
                'type' => 'libur_nasional',
                'is_custom' => false,
            ];
        }

        return null;
    }

    /**
     * Ambil seluruh hari libur dalam satu bulan [ 'Y-m-d' => [...] ].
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
