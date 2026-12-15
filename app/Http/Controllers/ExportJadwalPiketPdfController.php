<?php

namespace App\Http\Controllers;

use App\Models\JadwalPiket;
use App\Services\IndonesianHolidayService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ExportJadwalPiketPdfController extends Controller
{
    public function __invoke(Request $request)
    {
        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);

        if ($bulan < 1 || $bulan > 12) {
            $bulan = now()->month;
        }
        if ($tahun < 2020 || $tahun > 2099) {
            $tahun = now()->year;
        }

        $data = $this->buildViewData($bulan, $tahun);

        $pdf = Pdf::loadView('pdf.jadwal-piket', $data)
            ->setPaper('a4', 'landscape')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('defaultFont', 'Helvetica');

        $filename = 'Jadwal-Piket-PST-' . Str::slug($data['monthName']) . '.pdf';

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    /**
     * Susun data kalender piket bulanan agar siap dirender dalam 1 halaman PDF.
     */
    public function buildViewData(int $bulan, int $tahun): array
    {
        $startOfMonth = Carbon::create($tahun, $bulan, 1)->startOfDay();
        $endOfMonth = $startOfMonth->copy()->endOfMonth()->startOfDay();

        $jadwals = JadwalPiket::with('pegawaiPst')
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->get();

        $grouped = $jadwals->groupBy(fn ($item) => Carbon::parse($item->tanggal)->format('Y-m-d'));

        $hasWeekendSchedules = $jadwals->contains(
            fn ($item) => Carbon::parse($item->tanggal)->isWeekend()
        );

        $weeks = [];

        if ($hasWeekendSchedules) {
            $gridStart = $startOfMonth->copy()->startOfWeek(Carbon::MONDAY);
            $gridEnd = $endOfMonth->copy()->endOfWeek(Carbon::SUNDAY);
            $cursor = $gridStart->copy();

            while ($cursor <= $gridEnd) {
                $week = [];
                for ($i = 0; $i < 7; $i++) {
                    $week[] = $this->makeDayCell($cursor->copy(), $bulan, $grouped);
                    $cursor->addDay();
                }
                $weeks[] = $week;
            }

            $dayHeaders = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        } else {
            // Hari kerja saja (Senin - Jumat) agar tiap kolom lebar & terbaca jelas dalam 1 halaman
            $firstWeekday = $startOfMonth->copy();
            while ($firstWeekday->isWeekend()) {
                $firstWeekday->addDay();
            }

            $lastWeekday = $endOfMonth->copy();
            while ($lastWeekday->isWeekend()) {
                $lastWeekday->subDay();
            }

            $gridStart = $firstWeekday->copy()->startOfWeek(Carbon::MONDAY);
            $gridEnd = $lastWeekday->copy()->endOfWeek(Carbon::FRIDAY);
            $cursor = $gridStart->copy();

            while ($cursor <= $gridEnd) {
                $week = [];
                for ($i = 0; $i < 5; $i++) {
                    $week[] = $this->makeDayCell($cursor->copy(), $bulan, $grouped);
                    $cursor->addDay();
                }
                // Lompati Sabtu & Minggu
                $cursor->addDays(2);
                $weeks[] = $week;
            }

            $dayHeaders = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        }

        $logoBase64 = null;
        $logoPath = public_path('logo-bps.jpg');
        if (is_file($logoPath)) {
            $logoBase64 = 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents($logoPath));
        }

        // Rekap singkat beban shift per petugas
        $officerStats = $jadwals
            ->filter(fn ($j) => $j->pegawaiPst !== null)
            ->groupBy('pegawai_pst_id')
            ->map(function ($items) {
                $nama = $items->first()->pegawaiPst->nama_pegawai;
                return [
                    'nama' => $nama,
                    'jumlah' => $items->count(),
                ];
            })
            ->sortByDesc('jumlah')
            ->values();

        // Hitung tinggi baris dinamis agar kalender mengisi 1 halaman penuh A4 Landscape secara proporsional
        $weekCount = max(1, count($weeks));
        $rekapLinesEstimate = $officerStats->isEmpty() ? 0 : (int) ceil($officerStats->count() / 6);
        $chromeHeightPt = 114 + ($rekapLinesEstimate * 8.5);
        $availableGridPt = max(300, 558 - $chromeHeightPt);
        $rowHeightPt = (int) floor($availableGridPt / $weekCount);

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'monthName' => $startOfMonth->copy()->locale('id')->translatedFormat('F Y'),
            'printedAt' => now()->locale('id')->translatedFormat('d F Y'),
            'dayHeaders' => $dayHeaders,
            'weeks' => $weeks,
            'hasWeekendSchedules' => $hasWeekendSchedules,
            'rowHeightPt' => $rowHeightPt,
            'totalHariTerjadwal' => $grouped->count(),
            'totalPenugasan' => $jadwals->count(),
            'officerStats' => $officerStats,
            'logoBase64' => $logoBase64,
        ];
    }

    private function makeDayCell(Carbon $date, int $targetMonth, $grouped): array
    {
        $dateString = $date->format('Y-m-d');
        $dayItems = $grouped->get($dateString, collect());
        $holidayInfo = app(IndonesianHolidayService::class)->getHolidayInfo($date, true);

        return [
            'date' => $date,
            'dateString' => $dateString,
            'dayNumber' => $date->format('j'),
            'shortMonth' => $date->copy()->locale('id')->translatedFormat('M'),
            'isCurrentMonth' => $date->month === $targetMonth,
            'isFriday' => $date->dayOfWeek === Carbon::FRIDAY,
            'isWeekend' => $date->isWeekend(),
            'isHoliday' => $holidayInfo !== null,
            'holidayName' => $holidayInfo['name'] ?? null,
            'holidayType' => $holidayInfo['type'] ?? null,
            'pagi_pelayanan' => $dayItems->first(fn ($j) => $j->shift === 'Pagi' && $j->jenis_piket === 'Pelayanan')?->pegawaiPst?->nama_pegawai,
            'pagi_pengaduan' => $dayItems->first(fn ($j) => $j->shift === 'Pagi' && $j->jenis_piket === 'Pengaduan/Disabilitas')?->pegawaiPst?->nama_pegawai,
            'siang_pelayanan' => $dayItems->first(fn ($j) => $j->shift === 'Siang' && $j->jenis_piket === 'Pelayanan')?->pegawaiPst?->nama_pegawai,
            'siang_pengaduan' => $dayItems->first(fn ($j) => $j->shift === 'Siang' && $j->jenis_piket === 'Pengaduan/Disabilitas')?->pegawaiPst?->nama_pegawai,
            'hasAny' => $dayItems->isNotEmpty(),
        ];
    }
}
