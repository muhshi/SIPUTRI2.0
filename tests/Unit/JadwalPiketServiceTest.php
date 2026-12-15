<?php

namespace Tests\Unit;

use App\Models\JadwalPiket;
use App\Models\PegawaiPst;
use App\Services\JadwalPiketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalPiketServiceTest extends TestCase
{
    use RefreshDatabase;

    protected JadwalPiketService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new JadwalPiketService();
    }

    public function test_can_save_and_retrieve_daily_slots(): void
    {
        $officers = [];
        for ($i = 1; $i <= 4; $i++) {
            $officers[] = PegawaiPst::create([
                'nama_pegawai' => "Petugas {$i}",
                'nip' => "1990010120200{$i}100{$i}",
            ]);
        }

        $date = '2026-11-23';
        $slots = [
            'pagi_pelayanan_id' => $officers[0]->id,
            'pagi_pengaduan_id' => $officers[1]->id,
            'siang_pelayanan_id' => $officers[2]->id,
            'siang_pengaduan_id' => $officers[3]->id,
        ];

        $this->service->saveDailySlots($date, $slots);

        $retrieved = $this->service->getDailySlots($date);

        $this->assertEquals($officers[0]->id, $retrieved['pagi_pelayanan_id']);
        $this->assertEquals($officers[1]->id, $retrieved['pagi_pengaduan_id']);
        $this->assertEquals($officers[2]->id, $retrieved['siang_pelayanan_id']);
        $this->assertEquals($officers[3]->id, $retrieved['siang_pengaduan_id']);
    }

    public function test_prevents_duplicate_officer_on_same_day(): void
    {
        $officer = PegawaiPst::create([
            'nama_pegawai' => 'Petugas Rangkap',
            'nip' => '199001012020011099',
        ]);

        $this->expectException(\InvalidArgumentException::class);

        $this->service->saveDailySlots('2026-11-23', [
            'pagi_pelayanan_id' => $officer->id,
            'pagi_pengaduan_id' => $officer->id, // Duplicate!
            'siang_pelayanan_id' => null,
            'siang_pengaduan_id' => null,
        ]);
    }

    public function test_can_clear_slot_by_setting_null(): void
    {
        $officer = PegawaiPst::create([
            'nama_pegawai' => 'Petugas Solo',
            'nip' => '199001012020011088',
        ]);

        $date = '2026-11-23';
        $this->service->saveDailySlots($date, [
            'pagi_pelayanan_id' => $officer->id,
            'pagi_pengaduan_id' => null,
            'siang_pelayanan_id' => null,
            'siang_pengaduan_id' => null,
        ]);

        $this->assertDatabaseHas('jadwal_pikets', [
            'tanggal' => '2026-11-23 00:00:00',
            'shift' => 'Pagi',
            'jenis_piket' => 'Pelayanan',
        ]);

        // Clear slot
        $this->service->saveDailySlots($date, [
            'pagi_pelayanan_id' => null,
            'pagi_pengaduan_id' => null,
            'siang_pelayanan_id' => null,
            'siang_pengaduan_id' => null,
        ]);

        $this->assertDatabaseMissing('jadwal_pikets', [
            'tanggal' => '2026-11-23 00:00:00',
            'shift' => 'Pagi',
            'jenis_piket' => 'Pelayanan',
        ]);
    }

    public function test_can_generate_monthly_rotation_skipping_weekends(): void
    {
        $officerIds = [];
        for ($i = 1; $i <= 6; $i++) {
            $p = PegawaiPst::create([
                'nama_pegawai' => "Petugas {$i}",
                'nip' => "1990010120200{$i}200{$i}",
            ]);
            $officerIds[] = $p->id;
        }

        // Generate for November 2026
        $daysCount = $this->service->generateMonthlyRotation(2026, 11, $officerIds, true);

        // November 2026 has 21 weekdays (Mon-Fri)
        $this->assertGreaterThanOrEqual(20, $daysCount);

        // Ensure no weekends were scheduled
        $saturdaysAndSundays = JadwalPiket::whereYear('tanggal', 2026)
            ->whereMonth('tanggal', 11)
            ->get()
            ->filter(fn($j) => in_array($j->tanggal->dayOfWeek, [\Carbon\Carbon::SATURDAY, \Carbon\Carbon::SUNDAY]));

        $this->assertCount(0, $saturdaysAndSundays);
    }

    public function test_generate_monthly_rotation_skips_national_holidays_and_cleans_on_overwrite(): void
    {
        $officerIds = [];
        for ($i = 1; $i <= 5; $i++) {
            $p = PegawaiPst::create([
                'nama_pegawai' => "Petugas Libur {$i}",
                'nip' => "1991010120200{$i}300{$i}",
            ]);
            $officerIds[] = $p->id;
        }

        // Seed existing schedule on Jan 1, 2027 (Tahun Baru 2027 Masehi)
        JadwalPiket::create([
            'pegawai_pst_id' => $officerIds[0],
            'tanggal' => '2027-01-01',
            'shift' => 'Pagi',
            'jenis_piket' => 'Pelayanan',
        ]);

        // Generate Januari 2027 with overwrite = true and skipHolidays = true
        // Januari 2027 has 21 weekdays, minus 2 national holidays (2027-01-01, 2027-01-05) = 19 working days
        $daysCount = $this->service->generateMonthlyRotation(2027, 1, $officerIds, true, true, true);

        $this->assertSame(19, $daysCount);

        $this->assertSame(0, JadwalPiket::whereDate('tanggal', '2027-01-01')->count());
        $this->assertSame(0, JadwalPiket::whereDate('tanggal', '2027-01-05')->count());
        $this->assertSame(4, JadwalPiket::whereDate('tanggal', '2027-01-04')->count());
    }

    public function test_clear_holiday_schedules_in_month_deletes_only_holiday_dates(): void
    {
        $officer = PegawaiPst::create([
            'nama_pegawai' => 'Petugas Uji Libur',
            'nip' => '199201012020014001',
        ]);

        // Holiday date
        JadwalPiket::create([
            'pegawai_pst_id' => $officer->id,
            'tanggal' => '2027-01-01',
            'shift' => 'Pagi',
            'jenis_piket' => 'Pelayanan',
        ]);

        // Normal weekday
        JadwalPiket::create([
            'pegawai_pst_id' => $officer->id,
            'tanggal' => '2027-01-04',
            'shift' => 'Pagi',
            'jenis_piket' => 'Pelayanan',
        ]);

        $deleted = $this->service->clearHolidaySchedulesInMonth(2027, 1, true);

        $this->assertSame(1, $deleted);
        $this->assertSame(0, JadwalPiket::whereDate('tanggal', '2027-01-01')->count());
        $this->assertSame(1, JadwalPiket::whereDate('tanggal', '2027-01-04')->count());
    }

    public function test_smart_rotation_alternates_roles_and_maintains_day_spacing(): void
    {
        $officerIds = [];
        for ($i = 1; $i <= 20; $i++) {
            $p = PegawaiPst::create([
                'nama_pegawai' => "Petugas Adil {$i}",
                'nip' => '19930101202001' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]);
            $officerIds[] = $p->id;
        }

        // Generate Desember 2026
        $this->service->generateMonthlyRotation(2026, 12, $officerIds, true, true, true);

        $recordsByOfficer = JadwalPiket::whereYear('tanggal', 2026)
            ->whereMonth('tanggal', 12)
            ->orderBy('tanggal')
            ->get()
            ->groupBy('pegawai_pst_id');

        foreach ($recordsByOfficer as $officerId => $rows) {
            $prevRole = null;
            $prevDate = null;

            foreach ($rows as $row) {
                if ($prevRole !== null) {
                    $this->assertNotSame(
                        $prevRole,
                        $row->jenis_piket,
                        "Officer {$officerId} repeated role {$prevRole} instead of alternating."
                    );
                }

                if ($prevDate !== null) {
                    $gapDays = $prevDate->diffInDays($row->tanggal);
                    $this->assertGreaterThanOrEqual(
                        5,
                        $gapDays,
                        "Officer {$officerId} had gap of only {$gapDays} days."
                    );
                }

                $prevRole = $row->jenis_piket;
                $prevDate = $row->tanggal;
            }
        }
    }

    public function test_custom_wfh_holiday_and_mid_month_reshuffle_preserves_past_days(): void
    {
        $officerIds = [];
        for ($i = 1; $i <= 8; $i++) {
            $p = PegawaiPst::create([
                'nama_pegawai' => "Petugas WFH {$i}",
                'nip' => "19940101202001000{$i}",
            ]);
            $officerIds[] = $p->id;
        }

        // Generate awal Desember 2026
        $this->service->generateMonthlyRotation(2026, 12, $officerIds, true, true, true);

        $beforeWfhSnapshot = JadwalPiket::whereDate('tanggal', '2026-12-15')
            ->orderBy('id')
            ->pluck('pegawai_pst_id', 'shift')
            ->toArray();

        $this->assertSame(4, JadwalPiket::whereDate('tanggal', '2026-12-16')->count());

        // Tambah WFH Sekantor di tengah bulan (2026-12-16)
        \App\Models\HariLibur::create([
            'tanggal' => '2026-12-16',
            'nama_libur' => 'WFH Sekantor',
            'jenis' => 'wfh',
        ]);

        $regenDays = $this->service->regenerateFromDate('2026-12-16', $officerIds, true, true);
        $this->assertGreaterThan(0, $regenDays);

        // Tanggal 16 Des harus kosong
        $this->assertSame(0, JadwalPiket::whereDate('tanggal', '2026-12-16')->count());

        // Tanggal sebelum 16 Des (misal 15 Des) tidak boleh berubah
        $afterSnapshot = JadwalPiket::whereDate('tanggal', '2026-12-15')
            ->orderBy('id')
            ->pluck('pegawai_pst_id', 'shift')
            ->toArray();
        $this->assertSame($beforeWfhSnapshot, $afterSnapshot);
    }

    public function test_swap_or_move_slot_swaps_and_prevents_same_day_conflict(): void
    {
        $officers = [];
        for ($i = 1; $i <= 4; $i++) {
            $officers[] = PegawaiPst::create([
                'nama_pegawai' => "Swap Petugas {$i}",
                'nip' => "19950101202001000{$i}",
            ]);
        }

        $slotA = JadwalPiket::create([
            'pegawai_pst_id' => $officers[0]->id,
            'tanggal' => '2026-12-01',
            'shift' => 'Pagi',
            'jenis_piket' => 'Pelayanan',
            'is_notified' => true,
        ]);

        $slotB = JadwalPiket::create([
            'pegawai_pst_id' => $officers[1]->id,
            'tanggal' => '2026-12-02',
            'shift' => 'Siang',
            'jenis_piket' => 'Pengaduan/Disabilitas',
            'is_notified' => true,
        ]);

        // Tukar A dan B
        $res = $this->service->swapOrMoveSlot($slotA->id, '2026-12-02', 'siang_pengaduan_id', $slotB->id);
        $this->assertSame('swapped', $res['action']);

        $slotA->refresh();
        $slotB->refresh();
        $this->assertSame($officers[1]->id, $slotA->pegawai_pst_id);
        $this->assertSame($officers[0]->id, $slotB->pegawai_pst_id);
        $this->assertFalse($slotA->is_notified);
        $this->assertFalse($slotB->is_notified);

        // Uji penolakan konflik: officers[1] sudah di 2026-12-01 (slotA), jika slotC punya officers[1] di 2026-12-03,
        // menukar slotC ke 2026-12-01 dengan slotD (bukan slotA) harus gagal!
        $slotC = JadwalPiket::create([
            'pegawai_pst_id' => $officers[1]->id,
            'tanggal' => '2026-12-03',
            'shift' => 'Pagi',
            'jenis_piket' => 'Pelayanan',
        ]);
        $slotD = JadwalPiket::create([
            'pegawai_pst_id' => $officers[2]->id,
            'tanggal' => '2026-12-01',
            'shift' => 'Siang',
            'jenis_piket' => 'Pelayanan',
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->swapOrMoveSlot($slotC->id, '2026-12-01', 'siang_pelayanan_id', $slotD->id);
    }
}
