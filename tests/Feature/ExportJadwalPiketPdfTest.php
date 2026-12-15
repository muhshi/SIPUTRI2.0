<?php

namespace Tests\Feature;

use App\Filament\Widgets\JadwalPiketCalendarWidget;
use App\Http\Controllers\ExportJadwalPiketPdfController;
use App\Models\JadwalPiket;
use App\Models\PegawaiPst;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExportJadwalPiketPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_jadwal_piket_pdf_export(): void
    {
        $response = $this->get(route('export.jadwal-piket.pdf', ['bulan' => 12, 'tahun' => 2026]));
        $response->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_authenticated_user_can_stream_and_download_jadwal_piket_pdf(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $response = $this->get(route('export.jadwal-piket.pdf', ['bulan' => 12, 'tahun' => 2026]));
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');

        $downloadResponse = $this->get(route('export.jadwal-piket.pdf', [
            'bulan' => 12,
            'tahun' => 2026,
            'download' => 1,
        ]));
        $downloadResponse->assertStatus(200);
        $downloadResponse->assertHeader('content-type', 'application/pdf');
    }

    public function test_full_month_with_long_names_renders_in_strictly_one_page(): void
    {
        $names = [
            'Moh.Saiful Hidayah Brotowiyono, S.Si, MM.',
            'Herwastuti Dwi Oktaviani, A.Md., S.Pd.',
            'Muhammad Guntur Ilham, S.Tr.Stat.',
            'Wiwi Wilujeng Kusumawati, SE, M.M.',
            'Adib Sulthon Muammal S.Tr.Stat.',
            'Aji Wahyu Ramadhani, SST, M.Si',
            'Retno Dian Ika Wati, SST, M.M.',
            'Desi Indah Puji Lestari, A.Md.Bns.',
            'Ma\'ruf Susilo Yuwono, S.Sos.',
            'Anjung Budi Cahyono, S.M.',
            'Paramitha Hanifia, SST',
            'Evi Wahyu Wardani, S.Si',
            'M. Masykuri Zaen, SST',
            'Nunung Susanti, A.Md',
            'Aris Sutikno, SE',
            'Suko Prayogi, SP., M.E.',
            'Muna, S.Si',
            'Supriharto',
            'Musyafa\'ah, A.Md',
            'Budhi Setyono, S.Pd.',
            'Saiful Mujab, S.Pd.',
            'Abdul Khalim, A.Md.',
            'M. Abdul Muhshi, SST',
            'Adi Bagus Utomo',
            'Guruh Oktasatria Rachma Putra',
        ];

        $officers = collect($names)->map(fn ($name, $idx) => PegawaiPst::create([
            'nama_pegawai' => $name,
            'nip' => '1990010120200110' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
        ]));

        // Desember 2026 memiliki 23 hari kerja (5 baris minggu penuh)
        $cursor = Carbon::create(2026, 12, 1);
        $end = $cursor->copy()->endOfMonth();
        $officerIdx = 0;

        while ($cursor <= $end) {
            if (!$cursor->isWeekend()) {
                $slots = [
                    ['shift' => 'Pagi', 'jenis_piket' => 'Pelayanan'],
                    ['shift' => 'Pagi', 'jenis_piket' => 'Pengaduan/Disabilitas'],
                    ['shift' => 'Siang', 'jenis_piket' => 'Pelayanan'],
                    ['shift' => 'Siang', 'jenis_piket' => 'Pengaduan/Disabilitas'],
                ];

                foreach ($slots as $slot) {
                    $officer = $officers[$officerIdx % $officers->count()];
                    $officerIdx++;

                    JadwalPiket::create([
                        'pegawai_pst_id' => $officer->id,
                        'tanggal' => $cursor->format('Y-m-d'),
                        'shift' => $slot['shift'],
                        'jenis_piket' => $slot['jenis_piket'],
                    ]);
                }
            }
            $cursor->addDay();
        }

        $controller = new ExportJadwalPiketPdfController();
        $viewData = $controller->buildViewData(12, 2026);

        $this->assertFalse($viewData['hasWeekendSchedules']);
        $this->assertCount(5, $viewData['weeks']);
        $this->assertSame(92, $viewData['totalPenugasan']);

        $pdf = Pdf::loadView('pdf.jadwal-piket', $viewData)
            ->setPaper('a4', 'landscape')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('defaultFont', 'Helvetica');

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $pageCount = $dompdf->getCanvas()->get_page_count();

        $this->assertSame(1, $pageCount, "Expected full month schedule PDF to fit on 1 page, got {$pageCount} pages.");
    }

    public function test_month_with_weekend_schedules_also_renders_in_one_page(): void
    {
        $officer = PegawaiPst::create([
            'nama_pegawai' => 'M. Abdul Muhshi, SST',
            'nip' => '199302082017011001',
        ]);

        // Termasuk hari Sabtu agar memicu mode 7 kolom
        JadwalPiket::create([
            'pegawai_pst_id' => $officer->id,
            'tanggal' => '2026-12-05',
            'shift' => 'Pagi',
            'jenis_piket' => 'Pelayanan',
        ]);

        $controller = new ExportJadwalPiketPdfController();
        $viewData = $controller->buildViewData(12, 2026);

        $this->assertTrue($viewData['hasWeekendSchedules']);
        $this->assertCount(7, $viewData['dayHeaders']);

        $pdf = Pdf::loadView('pdf.jadwal-piket', $viewData)
            ->setPaper('a4', 'landscape')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('defaultFont', 'Helvetica');

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $pageCount = $dompdf->getCanvas()->get_page_count();

        $this->assertSame(1, $pageCount);
    }

    public function test_calendar_widget_displays_export_pdf_button_for_active_month(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $component = Livewire::test(JadwalPiketCalendarWidget::class)
            ->set('currentMonth', 1)
            ->set('currentYear', 2027);

        $html = $component->html();

        $component
            ->assertSee('Export PDF')
            ->assertSee('sp-cal-export-btn')
            ->assertSee('bulan=1')
            ->assertSee('tahun=2027');

        // Ensure href is NOT double-escaped (&amp;amp;)
        $this->assertStringNotContainsString('&amp;amp;', $html);
        $this->assertStringContainsString('bulan=1&amp;tahun=2027', $html);
    }

    public function test_pdf_contains_khomarudin_signature_and_holiday_labels(): void
    {
        $officer = PegawaiPst::create([
            'nama_pegawai' => 'M. Abdul Muhshi, SST',
            'nip' => '199302082017011001',
        ]);

        JadwalPiket::create([
            'pegawai_pst_id' => $officer->id,
            'tanggal' => '2027-01-04',
            'shift' => 'Pagi',
            'jenis_piket' => 'Pelayanan',
        ]);

        $controller = new ExportJadwalPiketPdfController();
        $viewData = $controller->buildViewData(1, 2027);

        $renderedHtml = view('pdf.jadwal-piket', $viewData)->render();
        $this->assertStringContainsString('Kepala BPS Kabupaten Demak', $renderedHtml);
        $this->assertStringContainsString('Khomarudin', $renderedHtml);
        $this->assertStringContainsString('Tahun Baru 2027 Masehi', $renderedHtml);
        $this->assertStringContainsString('Isra Mikraj Nabi Muhammad SAW 1448 H', $renderedHtml);

        $pdf = Pdf::loadView('pdf.jadwal-piket', $viewData)
            ->setPaper('a4', 'landscape')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('defaultFont', 'Helvetica');

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $this->assertSame(1, $dompdf->getCanvas()->get_page_count());
    }

    public function test_pdf_renders_custom_wfh_holiday_label_on_one_page(): void
    {
        \App\Models\HariLibur::create([
            'tanggal' => '2026-12-16',
            'nama_libur' => 'WFH Sekantor Uji Coba',
            'jenis' => 'wfh',
        ]);

        $controller = new ExportJadwalPiketPdfController();
        $viewData = $controller->buildViewData(12, 2026);
        $html = view('pdf.jadwal-piket', $viewData)->render();

        $this->assertStringContainsString('WFH Sekantor', $html);
        $this->assertStringContainsString('WFH Sekantor Uji Coba', $html);

        $pdf = Pdf::loadView('pdf.jadwal-piket', $viewData)
            ->setPaper('a4', 'landscape')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('defaultFont', 'Helvetica');

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $this->assertSame(1, $dompdf->getCanvas()->get_page_count());
    }
}
