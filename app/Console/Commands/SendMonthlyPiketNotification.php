<?php

namespace App\Console\Commands;

use App\Services\OpenWaService;
use App\Services\PiketNotificationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('piket:notify-monthly {--month= : Bulan 1-12 (default bulan ini)} {--year= : Tahun (default tahun ini)} {--officer= : ID pegawai_pst tertentu (opsional)} {--test-phone= : Kirim 1 pesan contoh ke nomor WA ini saja} {--delay=2 : Jeda detik antar pengiriman} {--dry-run : Simulasi tanpa mengirim pesan WA}')]
#[Description('Kirim rekap jadwal piket bulanan ke petugas via WhatsApp OpenWA')]
class SendMonthlyPiketNotification extends Command
{
    public function handle(PiketNotificationService $notificationService, OpenWaService $openWa): int
    {
        $month = (int) ($this->option('month') ?: now()->month);
        $year = (int) ($this->option('year') ?: now()->year);
        $officerId = $this->option('officer') ? (int) $this->option('officer') : null;
        $testPhone = $this->option('test-phone') ? (string) $this->option('test-phone') : null;
        $delay = max(0, (int) $this->option('delay'));
        $dryRun = (bool) $this->option('dry-run');

        if ($month < 1 || $month > 12) {
            $this->error('Parameter --month harus antara 1 sampai 12.');

            return self::INVALID;
        }

        if (!$dryRun) {
            $session = $openWa->getSessionStatus();
            if (!$session['ready']) {
                $this->error('Session OpenWA belum ready: ' . ($session['status'] ?? $session['error'] ?? 'unknown'));

                return self::FAILURE;
            }
            $this->info("OpenWA session aktif: {$openWa->getSessionId()} ({$session['phone']} - {$session['push_name']})");
        }

        $result = $notificationService->sendMonthlySummary($year, $month, $officerId, $delay, $dryRun, $testPhone);

        if ($result['total_officers'] === 0) {
            $this->warn("Tidak ditemukan jadwal piket untuk {$result['month_label']}.");

            return self::SUCCESS;
        }

        foreach ($result['details'] as $item) {
            match ($item['status']) {
                'sent' => $this->info("Terkirim ke {$item['nama']} ({$item['chat_id']})"),
                'dry_run' => $this->line("[DRY RUN] {$item['nama']}\n{$item['message']}\n---"),
                'skipped' => $this->warn("Dilewati {$item['nama']}: {$item['reason']}"),
                'failed' => $this->error("Gagal {$item['nama']}: {$item['error']}"),
                default => null,
            };
        }

        $this->info("Rekap {$result['month_label']} selesai. Petugas: {$result['total_officers']} | Terkirim: {$result['sent']} | Dilewati: {$result['skipped']} | Gagal: {$result['failed']}");

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
