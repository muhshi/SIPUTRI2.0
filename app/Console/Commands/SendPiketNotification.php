<?php

namespace App\Console\Commands;

use App\Services\PiketNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('piket:notify {--date= : Tanggal target YYYY-MM-DD (default hari ini)} {--dry-run : Simulasi tanpa mengirim pesan WA}')]
#[Description('Kirim notifikasi WA jadwal piket harian')]
class SendPiketNotification extends Command
{
    public function handle(PiketNotificationService $notificationService): int
    {
        $dateOption = $this->option('date');
        $targetDate = $dateOption ? Carbon::parse((string) $dateOption) : Carbon::today();
        $dryRun = (bool) $this->option('dry-run');

        $this->info("Mengecek jadwal piket untuk tanggal {$targetDate->toDateString()}" . ($dryRun ? ' [DRY RUN]' : '') . '...');

        $result = $notificationService->sendDailyReminders($targetDate, $dryRun);

        if ($result['total'] === 0) {
            $this->info('Tidak ada jadwal piket yang belum dinotifikasi untuk tanggal tersebut.');

            return self::SUCCESS;
        }

        foreach ($result['details'] as $item) {
            match ($item['status']) {
                'sent' => $this->info("Terkirim ke {$item['nama']} ({$item['chat_id']})"),
                'dry_run' => $this->line("[DRY RUN] {$item['nama']} ({$item['no_hp']})\n{$item['message']}\n---"),
                'skipped' => $this->warn("Dilewati {$item['nama']}: {$item['reason']}"),
                'failed' => $this->error("Gagal {$item['nama']}: {$item['error']}"),
                default => null,
            };
        }

        $this->info("Selesai. Total: {$result['total']} | Terkirim: {$result['sent']} | Dilewati: {$result['skipped']} | Gagal: {$result['failed']}");

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
