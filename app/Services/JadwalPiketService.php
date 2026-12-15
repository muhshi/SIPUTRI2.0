<?php

namespace App\Services;

use App\Models\JadwalPiket;
use App\Models\PegawaiPst;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class JadwalPiketService
{
    /**
     * Definisi 4 peran piket standar harian.
     */
    public const ROLE_CONFIG = [
        'pagi_pelayanan_id' => [
            'shift' => 'Pagi',
            'jenis_piket' => 'Pelayanan',
            'label' => 'Shift Pagi - Pelayanan',
        ],
        'pagi_pengaduan_id' => [
            'shift' => 'Pagi',
            'jenis_piket' => 'Pengaduan/Disabilitas',
            'label' => 'Shift Pagi - Pengaduan/Disabilitas',
        ],
        'siang_pelayanan_id' => [
            'shift' => 'Siang',
            'jenis_piket' => 'Pelayanan',
            'label' => 'Shift Siang - Pelayanan',
        ],
        'siang_pengaduan_id' => [
            'shift' => 'Siang',
            'jenis_piket' => 'Pengaduan/Disabilitas',
            'label' => 'Shift Siang - Pengaduan/Disabilitas',
        ],
    ];

    /**
     * Mengambil 4 slot petugas untuk tanggal tertentu.
     */
    public function getDailySlots(string|\DateTimeInterface $date): array
    {
        $dateStr = $date instanceof \DateTimeInterface
            ? Carbon::instance($date)->timezone(config('app.timezone'))->format('Y-m-d')
            : Carbon::parse($date)->timezone(config('app.timezone'))->format('Y-m-d');

        $existing = JadwalPiket::whereDate('tanggal', $dateStr)->get();

        $slots = [];
        foreach (self::ROLE_CONFIG as $slotKey => $config) {
            $record = $existing->first(function ($item) use ($config) {
                return $item->shift === $config['shift'] && $item->jenis_piket === $config['jenis_piket'];
            });
            $slots[$slotKey] = $record?->pegawai_pst_id;
        }

        return $slots;
    }

    /**
     * Menyimpan/memperbarui 4 slot petugas untuk tanggal tertentu.
     * Mencegah duplikasi petugas di hari yang sama.
     */
    public function saveDailySlots(string|\DateTimeInterface $date, array $slots, bool $sendWhatsApp = false): array
    {
        $dateStr = $date instanceof \DateTimeInterface
            ? Carbon::instance($date)->timezone(config('app.timezone'))->format('Y-m-d')
            : Carbon::parse($date)->timezone(config('app.timezone'))->format('Y-m-d');

        $assignedIds = [];
        foreach (array_keys(self::ROLE_CONFIG) as $key) {
            if (!empty($slots[$key])) {
                $assignedIds[$key] = (int) $slots[$key];
            }
        }

        if (count($assignedIds) !== count(array_unique($assignedIds))) {
            throw new \InvalidArgumentException('Petugas yang sama tidak boleh dijadwalkan lebih dari satu posisi di hari yang sama.');
        }

        $results = [];

        foreach (self::ROLE_CONFIG as $slotKey => $config) {
            $officerId = $assignedIds[$slotKey] ?? null;

            if ($officerId) {
                $jadwal = JadwalPiket::updateOrCreate(
                    [
                        'tanggal' => $dateStr,
                        'shift' => $config['shift'],
                        'jenis_piket' => $config['jenis_piket'],
                    ],
                    [
                        'pegawai_pst_id' => $officerId,
                    ]
                );

                if ($sendWhatsApp && !$jadwal->is_notified) {
                    $this->sendNotification($jadwal);
                }

                $results[$slotKey] = $jadwal;
            } else {
                JadwalPiket::whereDate('tanggal', $dateStr)
                    ->where('shift', $config['shift'])
                    ->where('jenis_piket', $config['jenis_piket'])
                    ->delete();

                $results[$slotKey] = null;
            }
        }

        return $results;
    }

    /**
     * Membuat rotasi otomatis yang adil untuk hari kerja (Senin - Jumat) dalam satu bulan penuh:
     * - Melewati Hari Libur Nasional, Cuti Bersama, & Libur Kustom (WFH/Kegiatan)
     * - Rotasi bergantian peran: jika sebelumnya Pelayanan maka berikutnya Pengaduan/Disabilitas (dan sebaliknya)
     * - Jarak antar piket dimaksimalkan agar tidak berdekatan
     */
    public function generateMonthlyRotation(
        int $year,
        int $month,
        array $officerIds,
        bool $overwriteExisting = false,
        bool $skipHolidays = true,
        bool $includeCutiBersama = true
    ): int {
        $startDate = Carbon::create($year, $month, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth()->startOfDay();

        return $this->generateRangeRotation(
            $startDate,
            $endDate,
            $officerIds,
            $overwriteExisting,
            $skipHolidays,
            $includeCutiBersama
        );
    }

    /**
     * Susun ulang rotasi sisa hari kerja dalam bulan yang sama mulai dari tanggal tertentu
     * (berguna ketika ada jadwal WFH / kegiatan mendadak di pertengahan bulan).
     * Jadwal sebelum $fromDate tetap dipertahankan dan dihitung sebagai histori keadilan bulan berjalan.
     */
    public function regenerateFromDate(
        string|\DateTimeInterface $fromDate,
        array $officerIds = [],
        bool $skipHolidays = true,
        bool $includeCutiBersama = true
    ): int {
        $start = $fromDate instanceof \DateTimeInterface
            ? Carbon::instance($fromDate)->startOfDay()
            : Carbon::parse($fromDate)->startOfDay();

        $end = $start->copy()->endOfMonth()->startOfDay();

        if (empty($officerIds)) {
            $officerIds = PegawaiPst::orderBy('id')->pluck('id')->all();
        }

        return $this->generateRangeRotation(
            $start,
            $end,
            $officerIds,
            true,
            $skipHolidays,
            $includeCutiBersama
        );
    }

    /**
     * Mesin inti rotasi piket adil dalam rentang tanggal tertentu (dalam satu bulan target).
     */
    protected function generateRangeRotation(
        Carbon $rangeStart,
        Carbon $rangeEnd,
        array $officerIds,
        bool $overwriteExisting,
        bool $skipHolidays,
        bool $includeCutiBersama
    ): int {
        $officerIds = array_values(array_unique(array_filter(array_map('intval', $officerIds))));

        if (count($officerIds) < 4) {
            throw new \InvalidArgumentException('Dibutuhkan minimal 4 petugas untuk rotasi piket harian.');
        }

        $holidayService = app(IndonesianHolidayService::class);
        $holidayService->flushCache();

        $monthStart = $rangeStart->copy()->startOfMonth()->startOfDay();
        $historyStart = $monthStart->copy()->subDays(60);

        // Inisialisasi state per petugas
        $state = [];
        foreach ($officerIds as $id) {
            $state[$id] = [
                'id' => $id,
                'total_count' => 0,
                'pagi_count' => 0,
                'siang_count' => 0,
                'last_date' => null,      // string Y-m-d
                'last_jenis' => null,     // 'Pelayanan' | 'Pengaduan/Disabilitas'
            ];
        }

        // Muat histori 60 hari ke belakang sebelum rangeStart untuk jarak hari & rotasi peran lintas bulan
        $priorRecords = JadwalPiket::whereDate('tanggal', '>=', $historyStart->format('Y-m-d'))
            ->whereDate('tanggal', '<', $rangeStart->format('Y-m-d'))
            ->orderBy('tanggal')
            ->get();

        foreach ($priorRecords as $rec) {
            $id = (int) $rec->pegawai_pst_id;
            if (!isset($state[$id])) {
                continue;
            }
            $recDate = Carbon::parse($rec->tanggal);
            $recDateStr = $recDate->format('Y-m-d');

            $state[$id]['last_date'] = $recDateStr;
            $state[$id]['last_jenis'] = $rec->jenis_piket;

            // Jika masih dalam bulan yang sama (misal kasus regenerateFromDate), hitung sebagai beban bulan ini
            if ($recDate->greaterThanOrEqualTo($monthStart)) {
                $state[$id]['total_count']++;
                if ($rec->shift === 'Pagi') {
                    $state[$id]['pagi_count']++;
                } else {
                    $state[$id]['siang_count']++;
                }
            }
        }

        // Jika tidak overwrite, muat slot yang sudah ada lengkap di rangeStart..rangeEnd agar ikut diperhitungkan
        if (!$overwriteExisting) {
            $preserved = JadwalPiket::whereDate('tanggal', '>=', $rangeStart->format('Y-m-d'))
                ->whereDate('tanggal', '<=', $rangeEnd->format('Y-m-d'))
                ->orderBy('tanggal')
                ->get()
                ->groupBy(fn ($item) => Carbon::parse($item->tanggal)->format('Y-m-d'));

            foreach ($preserved as $dateStr => $items) {
                if ($items->count() >= 4) {
                    foreach ($items as $rec) {
                        $id = (int) $rec->pegawai_pst_id;
                        if (!isset($state[$id])) {
                            continue;
                        }
                        $state[$id]['total_count']++;
                        $state[$id]['last_date'] = $dateStr;
                        $state[$id]['last_jenis'] = $rec->jenis_piket;
                        if ($rec->shift === 'Pagi') {
                            $state[$id]['pagi_count']++;
                        } else {
                            $state[$id]['siang_count']++;
                        }
                    }
                }
            }
        }

        // Jarak aman minimal (dalam hari kalender) berdasarkan jumlah petugas
        $officerCount = count($officerIds);
        $minGapDays = min(6, max(1, (int) floor($officerCount / 4)));

        $scheduledDays = 0;

        for ($date = $rangeStart->copy(); $date->lte($rangeEnd); $date->addDay()) {
            if ($date->isWeekend()) {
                continue;
            }

            $dateString = $date->format('Y-m-d');

            if ($skipHolidays && $holidayService->isHoliday($date, $includeCutiBersama)) {
                if ($overwriteExisting) {
                    JadwalPiket::whereDate('tanggal', $dateString)->delete();
                }
                continue;
            }

            $existing = JadwalPiket::whereDate('tanggal', $dateString)->get();
            if (!$overwriteExisting && $existing->count() >= 4) {
                continue;
            }

            $usedToday = [];
            $pelayananPair = [];
            $pengaduanPair = [];

            // Pilih secara bergantian: 1 Pelayanan, 1 Pengaduan, 1 Pelayanan, 1 Pengaduan
            // agar kedua jenis tugas mendapat prioritas petugas yang paling lama istirahat secara seimbang.
            for ($round = 0; $round < 2; $round++) {
                $pelId = $this->pickBestOfficerForRole($state, $usedToday, 'Pelayanan', $date, $minGapDays);
                $usedToday[$pelId] = true;
                $pelayananPair[] = $pelId;

                $pngId = $this->pickBestOfficerForRole($state, $usedToday, 'Pengaduan/Disabilitas', $date, $minGapDays);
                $usedToday[$pngId] = true;
                $pengaduanPair[] = $pngId;
            }

            // Atur Pagi vs Siang agar beban shift juga merata
            [$pagiPelId, $siangPelId] = $this->assignPagiSiang($pelayananPair[0], $pelayananPair[1], $state);
            [$pagiPngId, $siangPngId] = $this->assignPagiSiang($pengaduanPair[0], $pengaduanPair[1], $state);

            $slots = [
                'pagi_pelayanan_id' => $pagiPelId,
                'pagi_pengaduan_id' => $pagiPngId,
                'siang_pelayanan_id' => $siangPelId,
                'siang_pengaduan_id' => $siangPngId,
            ];

            $this->saveDailySlots($dateString, $slots, false);

            // Perbarui state petugas untuk iterasi hari berikutnya
            foreach ($slots as $slotKey => $officerId) {
                $cfg = self::ROLE_CONFIG[$slotKey];
                $state[$officerId]['total_count']++;
                $state[$officerId]['last_date'] = $dateString;
                $state[$officerId]['last_jenis'] = $cfg['jenis_piket'];
                if ($cfg['shift'] === 'Pagi') {
                    $state[$officerId]['pagi_count']++;
                } else {
                    $state[$officerId]['siang_count']++;
                }
            }

            $scheduledDays++;
        }

        return $scheduledDays;
    }

    /**
     * Memilih petugas terbaik untuk suatu peran pada tanggal tertentu:
     * 1. Jumlah piket bulan ini paling sedikit (pemerataan beban)
     * 2. Jarak hari dari piket terakhir tidak terlalu dekat (>= $minGapDays)
     * 3. Peran sebelumnya berbeda dengan $targetRole (Pelayanan <-> Pengaduan/Disabilitas)
     * 4. Tanggal piket terakhir paling lama / belum pernah piket
     */
    protected function pickBestOfficerForRole(
        array $state,
        array $usedToday,
        string $targetRole,
        Carbon $date,
        int $minGapDays
    ): int {
        $candidates = [];
        foreach ($state as $id => $info) {
            if (isset($usedToday[$id])) {
                continue;
            }

            $daysSince = $info['last_date'] !== null
                ? (int) Carbon::parse($info['last_date'])->diffInDays($date)
                : 9999;

            $tooRecent = $daysSince < $minGapDays ? 1 : 0;
            $roleMismatch = $info['last_jenis'] === $targetRole ? 1 : 0;

            $candidates[] = [
                'id' => $id,
                'total_count' => $info['total_count'],
                'too_recent' => $tooRecent,
                'role_mismatch' => $roleMismatch,
                'last_date' => $info['last_date'] ?? '0000-00-00',
            ];
        }

        usort($candidates, function (array $a, array $b) {
            return [$a['total_count'], $a['too_recent'], $a['role_mismatch'], $a['last_date'], $a['id']]
                <=> [$b['total_count'], $b['too_recent'], $b['role_mismatch'], $b['last_date'], $b['id']];
        });

        return $candidates[0]['id'];
    }

    /**
     * Tentukan siapa yang masuk Shift Pagi dan siapa Shift Siang dari 2 petugas dengan peran yang sama.
     *
     * @return array{0: int, 1: int} [pagiId, siangId]
     */
    protected function assignPagiSiang(int $idA, int $idB, array $state): array
    {
        $balanceA = $state[$idA]['pagi_count'] - $state[$idA]['siang_count'];
        $balanceB = $state[$idB]['pagi_count'] - $state[$idB]['siang_count'];

        return $balanceA <= $balanceB ? [$idA, $idB] : [$idB, $idA];
    }

    /**
     * Tukar jadwal antara dua slot (atau pindahkan ke slot kosong) via Drag & Drop di kalender.
     *
     * @return array{action: string, message: string}
     */
    public function swapOrMoveSlot(
        int $sourceJadwalId,
        string $targetDate,
        string $targetSlotKey,
        ?int $targetJadwalId = null
    ): array {
        if (!isset(self::ROLE_CONFIG[$targetSlotKey])) {
            throw new \InvalidArgumentException('Slot tujuan tidak valid.');
        }

        $targetConfig = self::ROLE_CONFIG[$targetSlotKey];
        $targetDateStr = Carbon::parse($targetDate)->format('Y-m-d');

        return DB::transaction(function () use ($sourceJadwalId, $targetDateStr, $targetConfig, $targetJadwalId) {
            $source = JadwalPiket::with('pegawaiPst')->findOrFail($sourceJadwalId);
            $sourceDateStr = Carbon::parse($source->tanggal)->format('Y-m-d');

            $target = $targetJadwalId
                ? JadwalPiket::with('pegawaiPst')->find($targetJadwalId)
                : JadwalPiket::with('pegawaiPst')
                    ->whereDate('tanggal', $targetDateStr)
                    ->where('shift', $targetConfig['shift'])
                    ->where('jenis_piket', $targetConfig['jenis_piket'])
                    ->first();

            if ($target && $target->id === $source->id) {
                return ['action' => 'noop', 'message' => 'Tidak ada perubahan.'];
            }

            $sourceName = $source->pegawaiPst?->nama_pegawai ?? 'Petugas';

            if ($target) {
                $targetName = $target->pegawaiPst?->nama_pegawai ?? 'Petugas';

                if ($sourceDateStr !== $targetDateStr) {
                    $sourceConflict = JadwalPiket::whereDate('tanggal', $targetDateStr)
                        ->where('pegawai_pst_id', $source->pegawai_pst_id)
                        ->where('id', '!=', $target->id)
                        ->exists();

                    if ($sourceConflict) {
                        throw new \InvalidArgumentException(
                            "Tidak dapat menukar: {$sourceName} sudah bertugas di tanggal " . Carbon::parse($targetDateStr)->locale('id')->translatedFormat('d M Y') . '.'
                        );
                    }

                    $targetConflict = JadwalPiket::whereDate('tanggal', $sourceDateStr)
                        ->where('pegawai_pst_id', $target->pegawai_pst_id)
                        ->where('id', '!=', $source->id)
                        ->exists();

                    if ($targetConflict) {
                        throw new \InvalidArgumentException(
                            "Tidak dapat menukar: {$targetName} sudah bertugas di tanggal " . Carbon::parse($sourceDateStr)->locale('id')->translatedFormat('d M Y') . '.'
                        );
                    }
                }

                $tmpOfficerId = $source->pegawai_pst_id;
                $source->update([
                    'pegawai_pst_id' => $target->pegawai_pst_id,
                    'is_notified' => false,
                ]);
                $target->update([
                    'pegawai_pst_id' => $tmpOfficerId,
                    'is_notified' => false,
                ]);

                return [
                    'action' => 'swapped',
                    'message' => "{$sourceName} ↔ {$targetName} berhasil ditukar.",
                ];
            }

            // Target slot kosong -> pindahkan slot
            if ($sourceDateStr !== $targetDateStr) {
                $conflict = JadwalPiket::whereDate('tanggal', $targetDateStr)
                    ->where('pegawai_pst_id', $source->pegawai_pst_id)
                    ->exists();

                if ($conflict) {
                    throw new \InvalidArgumentException(
                        "Tidak dapat memindahkan: {$sourceName} sudah bertugas di tanggal " . Carbon::parse($targetDateStr)->locale('id')->translatedFormat('d M Y') . '.'
                    );
                }
            }

            $source->update([
                'tanggal' => $targetDateStr,
                'shift' => $targetConfig['shift'],
                'jenis_piket' => $targetConfig['jenis_piket'],
                'is_notified' => false,
            ]);

            return [
                'action' => 'moved',
                'message' => "{$sourceName} berhasil dipindahkan ke " . Carbon::parse($targetDateStr)->locale('id')->translatedFormat('d M Y') . " ({$targetConfig['label']}).",
            ];
        });
    }

    /**
     * Menghapus jadwal piket yang jatuh pada Hari Libur (Nasional, Cuti Bersama, atau Custom WFH/Kegiatan) di bulan tertentu.
     */
    public function clearHolidaySchedulesInMonth(int $year, int $month, bool $includeCutiBersama = true): int
    {
        $holidayService = app(IndonesianHolidayService::class);
        $holidayService->flushCache();
        $holidays = $holidayService->getHolidaysForMonth($year, $month, $includeCutiBersama);
        if (empty($holidays)) {
            return 0;
        }

        $deleted = 0;
        foreach (array_keys($holidays) as $holidayDate) {
            $deleted += JadwalPiket::whereDate('tanggal', $holidayDate)->delete();
        }

        return $deleted;
    }

    /**
     * Kirim pesan notifikasi WA via OpenWA jika nomor HP tersedia.
     */
    protected function sendNotification(JadwalPiket $jadwal): void
    {
        $pegawai = $jadwal->pegawaiPst;
        if (!$pegawai || !$pegawai->no_hp) {
            return;
        }

        $no_hp = preg_replace('/[^0-9]/', '', $pegawai->no_hp);
        if (str_starts_with($no_hp, '0')) {
            $no_hp = '62' . substr($no_hp, 1);
        }
        if (!str_ends_with($no_hp, '@c.us')) {
            $no_hp .= '@c.us';
        }

        $tanggalFormat = Carbon::parse($jadwal->tanggal)->translatedFormat('l, d F Y');
        $pesan = "Halo *{$pegawai->nama_pegawai}*,\n\nAnda telah dijadwalkan untuk piket pada:\n📅 Tanggal: {$tanggalFormat}\n🏢 Bagian: {$jadwal->jenis_piket}\n⏰ Shift: {$jadwal->shift}\n\nTerima kasih.\n_Sistem SIPUTRI2.0_";

        try {
            $apiUrl = config('services.openwa.url', env('OPENWA_API_URL', 'http://openwa-api:2785'));
            $sessionId = config('services.openwa.session_id', env('OPENWA_SESSION_ID', 'wa-dspot-pst'));
            $apiKey = config('services.openwa.api_key', env('OPENWA_API_KEY'));

            $req = Http::timeout(5);
            if ($apiKey) {
                $req->withHeaders(['X-API-Key' => $apiKey]);
            }

            $response = $req->post("{$apiUrl}/api/sessions/{$sessionId}/messages/send-text", [
                'chatId' => $no_hp,
                'text' => $pesan,
            ]);

            if ($response->successful()) {
                $jadwal->update(['is_notified' => true]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal mengirim WhatsApp JadwalPiket: ' . $e->getMessage());
        }
    }
}
