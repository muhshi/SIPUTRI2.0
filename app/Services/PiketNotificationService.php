<?php

namespace App\Services;

use App\Models\JadwalPiket;
use App\Models\PegawaiPst;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PiketNotificationService
{
    public function __construct(
        protected OpenWaService $openWa
    ) {}

    /**
     * Susun teks pengingat mulai bertugas & presensi masuk untuk 1 slot jadwal piket.
     */
    public function buildDailyMessage(JadwalPiket $jadwal): string
    {
        $pegawai = $jadwal->pegawaiPst;
        $date = Carbon::parse($jadwal->tanggal)->locale('id');
        $tanggalLabel = $date->translatedFormat('l, d F Y');
        $jam = OpenWaService::shiftHours($jadwal->shift, $date);

        $pesan = "Halo *{$pegawai?->nama_pegawai}*,\n\n";
        $pesan .= "Pengingat dari *SIPUTRI 2.0*: hari ini (*{$tanggalLabel}*) Anda terjadwal menjadi petugas pelayanan di PST BPS Kabupaten Demak.\n\n";
        $pesan .= "Rincian Tugas:\n";
        $pesan .= "• Tugas: *Piket {$jadwal->jenis_piket}*\n";
        $pesan .= "• Shift: *{$jadwal->shift} ({$jam})*\n\n";
        $pesan .= "Mohon jangan lupa melakukan *presensi masuk* melalui:\n";
        $pesan .= "https://siputri.bpsdemak.com\n\n";
        $pesan .= "Selamat bertugas dan terima kasih!";

        return $pesan;
    }

    /**
     * Susun teks pengingat selesai pelayanan & presensi pulang/selesai.
     */
    public function buildEndOfShiftMessage(JadwalPiket $jadwal): string
    {
        $pegawai = $jadwal->pegawaiPst;
        $date = Carbon::parse($jadwal->tanggal)->locale('id');
        $tanggalLabel = $date->translatedFormat('l, d F Y');
        $jam = OpenWaService::shiftHours($jadwal->shift, $date);

        $pesan = "Halo *{$pegawai?->nama_pegawai}*,\n\n";
        $pesan .= "Waktu piket pelayanan Anda hari ini (*{$tanggalLabel}*) untuk *Shift {$jadwal->shift} ({$jam})* — *Piket {$jadwal->jenis_piket}* telah selesai.\n\n";
        $pesan .= "Mohon jangan lupa melakukan *presensi selesai pelayanan* di:\n";
        $pesan .= "https://siputri.bpsdemak.com\n\n";
        $pesan .= "Terima kasih atas pelayanannya hari ini!";

        return $pesan;
    }

    /**
     * Susun teks rekap jadwal piket bulanan untuk 1 petugas.
     *
     * @param  Collection<int, JadwalPiket>  $jadwals
     */
    public function buildMonthlySummaryMessage(PegawaiPst $pegawai, Collection $jadwals, int $year, int $month): string
    {
        $monthLabel = Carbon::create($year, $month, 1)->locale('id')->translatedFormat('F Y');
        $sorted = $jadwals->sortBy(
            fn (JadwalPiket $j) => Carbon::parse($j->tanggal)->format('Y-m-d') . '_' . ($j->shift === 'Pagi' ? '0' : '1')
        )->values();

        $pesan = "Halo *{$pegawai->nama_pegawai}*,\n\n";
        $pesan .= "Berikut adalah *Jadwal Piket Pelayanan Statistik Terpadu (PST)* BPS Kabupaten Demak untuk bulan *{$monthLabel}*:\n\n";

        foreach ($sorted as $idx => $jadwal) {
            $date = Carbon::parse($jadwal->tanggal)->locale('id');
            $tanggalLabel = $date->translatedFormat('l, d F Y');
            $jam = OpenWaService::shiftHours($jadwal->shift, $date);
            $no = $idx + 1;

            $pesan .= "{$no}. *{$tanggalLabel}*\n";
            $pesan .= "   • Tugas: Piket {$jadwal->jenis_piket}\n";
            $pesan .= "   • Shift: {$jadwal->shift} ({$jam})\n";
        }

        $total = $sorted->count();
        $pesan .= "\nTotal penugasan bulan ini: *{$total} kali*\n";
        $pesan .= "Mohon dicatat dan dilaksanakan sesuai jadwal. Saat hari bertugas, jangan lupa melakukan *presensi masuk* dan *presensi selesai pelayanan* melalui https://siputri.bpsdemak.com. Jika berhalangan, silakan berkoordinasi dengan petugas lain untuk penukaran jadwal. Terima kasih!\n\n";
        $pesan .= "_Pesan otomatis dari SIPUTRI 2.0_";

        return $pesan;
    }

    /**
     * Ambil ringkasan kesiapan penerima notifikasi bulanan.
     *
     * @return array{
     *     month_label: string,
     *     total_slots: int,
     *     total_officers: int,
     *     ready_count: int,
     *     missing_phone_names: array<int, string>,
     *     grouped: Collection<int, array{pegawai: PegawaiPst, jadwals: Collection<int, JadwalPiket>, valid_phone: bool}>
     * }
     */
    public function getMonthlyRecipientSummary(int $year, int $month, ?int $officerId = null): array
    {
        $query = JadwalPiket::with('pegawaiPst')
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->orderBy('tanggal');

        if ($officerId !== null) {
            $query->where('pegawai_pst_id', $officerId);
        }

        $jadwals = $query->get();

        $grouped = $jadwals
            ->filter(fn (JadwalPiket $j) => $j->pegawaiPst !== null)
            ->groupBy('pegawai_pst_id')
            ->map(function (Collection $items) {
                /** @var PegawaiPst $pegawai */
                $pegawai = $items->first()->pegawaiPst;

                return [
                    'pegawai' => $pegawai,
                    'jadwals' => $items,
                    'valid_phone' => $this->openWa->formatChatId($pegawai->no_hp) !== null,
                ];
            })
            ->sortBy(fn (array $entry) => $entry['pegawai']->nama_pegawai)
            ->values();

        $missingNames = $grouped
            ->filter(fn (array $entry) => !$entry['valid_phone'])
            ->map(fn (array $entry) => $entry['pegawai']->nama_pegawai)
            ->values()
            ->all();

        return [
            'month_label' => Carbon::create($year, $month, 1)->locale('id')->translatedFormat('F Y'),
            'total_slots' => $jadwals->count(),
            'total_officers' => $grouped->count(),
            'ready_count' => $grouped->where('valid_phone', true)->count(),
            'missing_phone_names' => $missingNames,
            'grouped' => $grouped,
        ];
    }

    /**
     * Kirim notifikasi pengingat harian untuk tanggal tertentu (default hari ini).
     *
     * @param  string  $type  'start' (awal tugas & presensi masuk) atau 'end' (selesai pelayanan & presensi selesai)
     *
     * @return array{
     *     date: string,
     *     type: string,
     *     total: int,
     *     sent: int,
     *     skipped: int,
     *     failed: int,
     *     details: array<int, array<string, mixed>>
     * }
     */
    public function sendDailyReminders(?Carbon $date = null, bool $dryRun = false, ?string $shift = null, string $type = 'start'): array
    {
        if (!in_array($type, ['start', 'end'], true)) {
            throw new \InvalidArgumentException("Tipe notifikasi harus 'start' atau 'end'.");
        }

        $targetDate = ($date ?? Carbon::today())->toDateString();
        $notifiedColumn = $type === 'end' ? 'is_end_notified' : 'is_notified';

        $query = JadwalPiket::with('pegawaiPst')
            ->whereDate('tanggal', $targetDate)
            ->where($notifiedColumn, false)
            ->orderBy('shift');

        if ($shift !== null && $shift !== '') {
            $query->where('shift', $shift);
        }

        $jadwals = $query->get();

        $sent = 0;
        $skipped = 0;
        $failed = 0;
        $details = [];

        foreach ($jadwals as $jadwal) {
            $pegawai = $jadwal->pegawaiPst;
            $nama = $pegawai?->nama_pegawai ?? 'Tanpa Nama';

            if (!$pegawai || !$this->openWa->formatChatId($pegawai->no_hp)) {
                $skipped++;
                $details[] = [
                    'jadwal_id' => $jadwal->id,
                    'nama' => $nama,
                    'status' => 'skipped',
                    'reason' => 'Nomor HP tidak tersedia atau tidak valid',
                ];
                continue;
            }

            if ($type === 'end') {
                $alreadyCheckedOut = Presensi::where('pegawai_id', $pegawai->id)
                    ->whereDate('tanggal', $targetDate)
                    ->whereNotNull('jam_selesai')
                    ->exists();

                if ($alreadyCheckedOut) {
                    if (!$dryRun) {
                        $jadwal->update(['is_end_notified' => true]);
                    }
                    $skipped++;
                    $details[] = [
                        'jadwal_id' => $jadwal->id,
                        'nama' => $nama,
                        'status' => 'skipped',
                        'reason' => 'Sudah melakukan presensi selesai pelayanan',
                    ];
                    continue;
                }
            }

            $message = $type === 'end'
                ? $this->buildEndOfShiftMessage($jadwal)
                : $this->buildDailyMessage($jadwal);

            if ($dryRun) {
                $sent++;
                $details[] = [
                    'jadwal_id' => $jadwal->id,
                    'nama' => $nama,
                    'no_hp' => $pegawai->no_hp,
                    'status' => 'dry_run',
                    'message' => $message,
                ];
                continue;
            }

            $result = $this->openWa->sendText((string) $pegawai->no_hp, $message);

            if ($result['success']) {
                $jadwal->update([$notifiedColumn => true]);
                $sent++;
                $details[] = [
                    'jadwal_id' => $jadwal->id,
                    'nama' => $nama,
                    'chat_id' => $result['chat_id'],
                    'status' => 'sent',
                ];
            } else {
                $failed++;
                $details[] = [
                    'jadwal_id' => $jadwal->id,
                    'nama' => $nama,
                    'chat_id' => $result['chat_id'],
                    'status' => 'failed',
                    'error' => $result['error'],
                ];
            }
        }

        return [
            'date' => $targetDate,
            'type' => $type,
            'total' => $jadwals->count(),
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
            'details' => $details,
        ];
    }

    /**
     * Kirim rekap jadwal bulanan via WhatsApp (1 pesan per petugas).
     *
     * Catatan: Tidak mengubah flag `is_notified` per slot karena flag tersebut
     * digunakan oleh pengingat pagi hari-H (`piket:notify`).
     *
     * @return array{
     *     month_label: string,
     *     total_officers: int,
     *     sent: int,
     *     skipped: int,
     *     failed: int,
     *     details: array<int, array<string, mixed>>
     * }
     */
    public function sendMonthlySummary(
        int $year,
        int $month,
        ?int $officerId = null,
        int $delaySeconds = 1,
        bool $dryRun = false,
        ?string $testPhone = null
    ): array {
        $summary = $this->getMonthlyRecipientSummary($year, $month, $officerId);
        $grouped = $summary['grouped'];

        if ($grouped->isEmpty()) {
            return [
                'month_label' => $summary['month_label'],
                'total_officers' => 0,
                'sent' => 0,
                'skipped' => 0,
                'failed' => 0,
                'details' => [],
            ];
        }

        // Jika mode uji coba ke 1 nomor tes, kirim hanya 1 contoh pesan (petugas pertama)
        if ($testPhone !== null && trim($testPhone) !== '') {
            $sample = $grouped->first();
            /** @var PegawaiPst $pegawai */
            $pegawai = $sample['pegawai'];
            $message = $this->buildMonthlySummaryMessage($pegawai, $sample['jadwals'], $year, $month);

            if ($dryRun) {
                return [
                    'month_label' => $summary['month_label'],
                    'total_officers' => 1,
                    'sent' => 1,
                    'skipped' => 0,
                    'failed' => 0,
                    'details' => [[
                        'nama' => $pegawai->nama_pegawai,
                        'test_phone' => $testPhone,
                        'status' => 'dry_run',
                        'message' => $message,
                    ]],
                ];
            }

            $res = $this->openWa->sendText($testPhone, $message);

            return [
                'month_label' => $summary['month_label'],
                'total_officers' => 1,
                'sent' => $res['success'] ? 1 : 0,
                'skipped' => 0,
                'failed' => $res['success'] ? 0 : 1,
                'details' => [[
                    'nama' => $pegawai->nama_pegawai,
                    'chat_id' => $res['chat_id'],
                    'status' => $res['success'] ? 'sent' : 'failed',
                    'error' => $res['error'],
                ]],
            ];
        }

        $sent = 0;
        $skipped = 0;
        $failed = 0;
        $details = [];
        $sentAnyBefore = false;

        foreach ($grouped as $entry) {
            /** @var PegawaiPst $pegawai */
            $pegawai = $entry['pegawai'];

            if (!$entry['valid_phone']) {
                $skipped++;
                $details[] = [
                    'pegawai_id' => $pegawai->id,
                    'nama' => $pegawai->nama_pegawai,
                    'status' => 'skipped',
                    'reason' => 'Nomor HP kosong atau tidak valid',
                ];
                continue;
            }

            $message = $this->buildMonthlySummaryMessage($pegawai, $entry['jadwals'], $year, $month);

            if ($dryRun) {
                $sent++;
                $details[] = [
                    'pegawai_id' => $pegawai->id,
                    'nama' => $pegawai->nama_pegawai,
                    'no_hp' => $pegawai->no_hp,
                    'shifts' => $entry['jadwals']->count(),
                    'status' => 'dry_run',
                    'message' => $message,
                ];
                continue;
            }

            if ($sentAnyBefore && $delaySeconds > 0) {
                sleep($delaySeconds);
            }

            $res = $this->openWa->sendText((string) $pegawai->no_hp, $message);
            $sentAnyBefore = true;

            if ($res['success']) {
                $sent++;
                $details[] = [
                    'pegawai_id' => $pegawai->id,
                    'nama' => $pegawai->nama_pegawai,
                    'chat_id' => $res['chat_id'],
                    'shifts' => $entry['jadwals']->count(),
                    'status' => 'sent',
                ];
            } else {
                $failed++;
                $details[] = [
                    'pegawai_id' => $pegawai->id,
                    'nama' => $pegawai->nama_pegawai,
                    'chat_id' => $res['chat_id'],
                    'status' => 'failed',
                    'error' => $res['error'],
                ];
            }
        }

        return [
            'month_label' => $summary['month_label'],
            'total_officers' => $grouped->count(),
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
            'details' => $details,
        ];
    }
}
