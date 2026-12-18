<?php

namespace App\Console\Commands;

use App\Services\PiketNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('piket:notify {--date= : Tanggal target YYYY-MM-DD (default hari ini)} {--shift= : Filter shift (Pagi atau Siang)} {--type=start : Jenis notifikasi (start = awal tugas, end = selesai pelayanan)} {--dry-run : Simulasi tanpa mengirim pesan WA}')]
#[Description('Kirim notifikasi WA jadwal piket harian (awal tugas & selesai pelayanan)')]
class SendPiketNotification extends Command
{
    public function handle(PiketNotificationService $notificationService): int
    {
        $dateOption = $this->option('date');
        $targetDate = $dateOption ? Carbon::parse((string) $dateOption) : Carbon::today();
        $shift = $this->option('shift') ? ucfirst(strtolower(trim((string) $this->option('shift')))) : null;
        $type = strtolower(trim((string) ($this->option('type') ?: 'start')));
        $dryRun = (bool) $this->option('dry-run');

        if ($shift !== null && !in_array($shift, ['Pagi', 'Siang'], true)) {
            $this->error('Parameter --shift harus bernilai Pagi atau Siang.');

            return self::INVALID;
        }

        if (!in_array($type, ['start', 'end'], true)) {
            $this->error('Parameter --type harus bernilai start atau end.');

            return self::INVALID;
        }

        $shiftInfo = $shift ? " (Shift {$shift}, type={$type})" : " (type={$type})";
        $this->info("Mengecek jadwal piket untuk tanggal {$targetDate->toDateString()}{$shiftInfo}" . ($dryRun ? ' [DRY RUN]' : '') . '...');

        $result = $notificationService->sendDailyReminders($targetDate, $dryRun, $shift, $type);

        if ($result['total'] === 0) {
            $this->info('Tidak ada jadwal piket yang belum dinotifikasi untuk target tersebut.');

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
