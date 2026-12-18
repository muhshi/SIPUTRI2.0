<?php

namespace Tests\Feature;

use App\Filament\Widgets\JadwalPiketCalendarWidget;
use App\Models\JadwalPiket;
use App\Models\PegawaiPst;
use App\Models\Presensi;
use App\Models\User;
use App\Services\OpenWaService;
use App\Services\PiketNotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class PiketNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.openwa.url' => 'http://openwa.test',
            'services.openwa.session_id' => 'wa-dspot-pst',
            'services.openwa.api_key' => 'test-key',
        ]);
    }

    public function test_openwa_formats_indonesian_phone_numbers(): void
    {
        $openWa = new OpenWaService();

        $this->assertSame('6281234567890@c.us', $openWa->formatChatId('081234567890'));
        $this->assertSame('6281234567890@c.us', $openWa->formatChatId('6281234567890'));
        $this->assertSame('6281234567890@c.us', $openWa->formatChatId('+62 812-3456-7890'));
        $this->assertSame('6281234567890@c.us', $openWa->formatChatId('81234567890'));
        $this->assertNull($openWa->formatChatId(''));
        $this->assertNull($openWa->formatChatId('12345'));
    }

    public function test_daily_reminders_send_via_openwa_and_mark_notified(): void
    {
        Http::fake([
            'http://openwa.test/api/sessions/wa-dspot-pst/messages/send-text' => Http::response(['messageId' => 'msg-1'], 201),
        ]);

        $readyOfficer = PegawaiPst::create([
            'nama_pegawai' => 'Budi Santoso',
            'nip' => '199001012020011001',
            'no_hp' => '081234567890',
        ]);
        $noPhoneOfficer = PegawaiPst::create([
            'nama_pegawai' => 'Tanpa HP',
            'nip' => '199001012020011002',
            'no_hp' => null,
        ]);

        // Jumat 2027-01-08 -> Shift Pagi harus 08.00 - 11.30 WIB
        $jadwalReady = JadwalPiket::create([
            'pegawai_pst_id' => $readyOfficer->id,
            'tanggal' => '2027-01-08',
            'jenis_piket' => 'Pelayanan',
            'shift' => 'Pagi',
            'is_notified' => false,
        ]);
        $jadwalNoPhone = JadwalPiket::create([
            'pegawai_pst_id' => $noPhoneOfficer->id,
            'tanggal' => '2027-01-08',
            'jenis_piket' => 'Pengaduan/Disabilitas',
            'shift' => 'Siang',
            'is_notified' => false,
        ]);

        $result = app(PiketNotificationService::class)->sendDailyReminders(Carbon::parse('2027-01-08'));

        $this->assertSame(2, $result['total']);
        $this->assertSame(1, $result['sent']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(0, $result['failed']);

        $this->assertTrue($jadwalReady->fresh()->is_notified);
        $this->assertFalse($jadwalNoPhone->fresh()->is_notified);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'http://openwa.test/api/sessions/wa-dspot-pst/messages/send-text'
                && $request->header('X-API-Key')[0] === 'test-key'
                && $request['chatId'] === '6281234567890@c.us'
                && str_contains($request['text'], '08.00 - 11.30 WIB')
                && str_contains($request['text'], 'https://siputri.bpsdemak.com')
                && str_contains($request['text'], 'presensi masuk');
        });
    }

    public function test_monthly_summary_groups_shifts_per_officer_without_overwriting_daily_flag(): void
    {
        Http::fake([
            'http://openwa.test/api/sessions/wa-dspot-pst' => Http::response(['status' => 'ready', 'phone' => '6285293073430', 'pushName' => 'PST BPS DEMAK'], 200),
            'http://openwa.test/api/sessions/wa-dspot-pst/messages/send-text' => Http::response(['messageId' => 'msg-2'], 201),
        ]);

        $officer = PegawaiPst::create([
            'nama_pegawai' => 'Siti Aminah',
            'nip' => '199102022020012001',
            'no_hp' => '085612345678',
        ]);

        $j2 = JadwalPiket::create([
            'pegawai_pst_id' => $officer->id,
            'tanggal' => '2027-01-15',
            'jenis_piket' => 'Pengaduan/Disabilitas',
            'shift' => 'Siang',
            'is_notified' => false,
        ]);
        $j1 = JadwalPiket::create([
            'pegawai_pst_id' => $officer->id,
            'tanggal' => '2027-01-04',
            'jenis_piket' => 'Pelayanan',
            'shift' => 'Pagi',
            'is_notified' => false,
        ]);

        $this->artisan('piket:notify-monthly', [
            '--month' => 1,
            '--year' => 2027,
            '--delay' => 0,
        ])->assertExitCode(0);

        Http::assertSentCount(2); // 1 session check + 1 combined summary message
        Http::assertSent(function (Request $request) {
            if (!str_ends_with($request->url(), '/messages/send-text')) {
                return false;
            }

            $text = $request['text'];
            $posFirst = strpos($text, '1. *Senin, 04 Januari 2027*');
            $posSecond = strpos($text, '2. *Jumat, 15 Januari 2027*');

            return $request['chatId'] === '6285612345678@c.us'
                && $posFirst !== false
                && $posSecond !== false
                && $posFirst < $posSecond
                && str_contains($text, 'Total penugasan bulan ini: *2 kali*')
                && str_contains($text, '08.00 - 12.00 WIB')
                && str_contains($text, '11.30 - 15.30 WIB');
        });

        // Flag harian tetap false agar pengingat hari-H jam 06:00 tetap terkirim
        $this->assertFalse($j1->fresh()->is_notified);
        $this->assertFalse($j2->fresh()->is_notified);
    }

    public function test_calendar_widget_can_send_monthly_whatsapp_test_and_all(): void
    {
        Http::fake([
            'http://openwa.test/api/sessions/wa-dspot-pst' => Http::response(['status' => 'ready', 'phone' => '6285293073430', 'pushName' => 'PST BPS DEMAK'], 200),
            'http://openwa.test/api/sessions/wa-dspot-pst/messages/send-text' => Http::response(['messageId' => 'msg-3'], 201),
        ]);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $officer = PegawaiPst::create([
            'nama_pegawai' => 'Ahmad Test',
            'nip' => '199203032020011001',
            'no_hp' => '081399998888',
        ]);

        JadwalPiket::create([
            'pegawai_pst_id' => $officer->id,
            'tanggal' => '2027-01-05',
            'jenis_piket' => 'Pelayanan',
            'shift' => 'Pagi',
            'is_notified' => false,
        ]);

        Livewire::test(JadwalPiketCalendarWidget::class)
            ->set('currentMonth', 1)
            ->set('currentYear', 2027)
            ->callAction('sendMonthlyWhatsapp', [
                'target_mode' => 'test',
                'test_phone' => '085159139960',
            ])
            ->assertHasNoActionErrors();

        Http::assertSent(function (Request $request) {
            return str_ends_with($request->url(), '/messages/send-text')
                && $request['chatId'] === '6285159139960@c.us'
                && str_contains($request['text'], 'Ahmad Test');
        });
    }

    public function test_daily_command_can_filter_by_shift(): void
    {
        Http::fake([
            'http://openwa.test/api/sessions/wa-dspot-pst/messages/send-text' => Http::response(['messageId' => 'msg-4'], 201),
        ]);

        $pagiOfficer = PegawaiPst::create([
            'nama_pegawai' => 'Petugas Pagi',
            'nip' => '199301012020011001',
            'no_hp' => '081211112222',
        ]);
        $siangOfficer = PegawaiPst::create([
            'nama_pegawai' => 'Petugas Siang',
            'nip' => '199301012020011002',
            'no_hp' => '081233334444',
        ]);

        $jPagi = JadwalPiket::create([
            'pegawai_pst_id' => $pagiOfficer->id,
            'tanggal' => '2027-01-06',
            'jenis_piket' => 'Pelayanan',
            'shift' => 'Pagi',
            'is_notified' => false,
        ]);
        $jSiang = JadwalPiket::create([
            'pegawai_pst_id' => $siangOfficer->id,
            'tanggal' => '2027-01-06',
            'jenis_piket' => 'Pelayanan',
            'shift' => 'Siang',
            'is_notified' => false,
        ]);

        $this->artisan('piket:notify', [
            '--date' => '2027-01-06',
            '--shift' => 'Pagi',
        ])->assertExitCode(0);

        $this->assertTrue($jPagi->fresh()->is_notified);
        $this->assertFalse($jSiang->fresh()->is_notified);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r['chatId'] === '6281211112222@c.us');
    }

    public function test_end_of_shift_reminder_skips_checked_out_and_reminds_pending(): void
    {
        Http::fake([
            'http://openwa.test/api/sessions/wa-dspot-pst/messages/send-text' => Http::response(['messageId' => 'msg-5'], 201),
        ]);

        $pendingOfficer = PegawaiPst::create([
            'nama_pegawai' => 'Belum Presensi Selesai',
            'nip' => '199401012020011001',
            'no_hp' => '081255556666',
        ]);
        $doneOfficer = PegawaiPst::create([
            'nama_pegawai' => 'Sudah Presensi Selesai',
            'nip' => '199401012020011002',
            'no_hp' => '081277778888',
        ]);

        $jPending = JadwalPiket::create([
            'pegawai_pst_id' => $pendingOfficer->id,
            'tanggal' => '2027-01-07',
            'jenis_piket' => 'Pelayanan',
            'shift' => 'Pagi',
            'is_notified' => true,
            'is_end_notified' => false,
        ]);
        $jDone = JadwalPiket::create([
            'pegawai_pst_id' => $doneOfficer->id,
            'tanggal' => '2027-01-07',
            'jenis_piket' => 'Pengaduan/Disabilitas',
            'shift' => 'Pagi',
            'is_notified' => true,
            'is_end_notified' => false,
        ]);

        // Pending baru absen masuk (jam_selesai masih null), Done sudah absen selesai
        Presensi::create([
            'pegawai_id' => $pendingOfficer->id,
            'tanggal' => '2027-01-07',
            'jam_masuk' => '08:02:00',
            'jam_selesai' => null,
            'status' => 'Hadir',
        ]);
        Presensi::create([
            'pegawai_id' => $doneOfficer->id,
            'tanggal' => '2027-01-07',
            'jam_masuk' => '08:00:00',
            'jam_selesai' => '11:31:00',
            'status' => 'Selesai',
        ]);

        $this->artisan('piket:notify', [
            '--date' => '2027-01-07',
            '--shift' => 'Pagi',
            '--type' => 'end',
        ])->assertExitCode(0);

        $this->assertTrue($jPending->fresh()->is_end_notified);
        $this->assertTrue($jDone->fresh()->is_end_notified);

        Http::assertSentCount(1);
        Http::assertSent(function (Request $r) {
            return $r['chatId'] === '6281255556666@c.us'
                && str_contains($r['text'], 'presensi selesai pelayanan')
                && str_contains($r['text'], 'https://siputri.bpsdemak.com');
        });
    }
}
