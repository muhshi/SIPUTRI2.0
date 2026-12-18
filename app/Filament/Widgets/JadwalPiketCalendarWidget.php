<?php

namespace App\Filament\Widgets;

use App\Models\HariLibur;
use App\Models\JadwalPiket;
use App\Models\PegawaiPst;
use App\Services\IndonesianHolidayService;
use App\Services\JadwalPiketService;
use App\Services\OpenWaService;
use App\Services\PiketNotificationService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;

class JadwalPiketCalendarWidget extends Widget implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    protected string $view = 'filament.widgets.jadwal-piket-calendar-widget';
    protected int | string | array $columnSpan = 'full';

    protected static bool $isDiscovered = false;

    public $currentMonth;
    public $currentYear;
    public $isEditMode = false;

    public function mount()
    {
        $this->currentMonth = now()->month;
        $this->currentYear = now()->year;
    }

    public function toggleEditMode()
    {
        $this->isEditMode = !$this->isEditMode;
    }

    public function nextMonth()
    {
        $date = Carbon::create((int) $this->currentYear, (int) $this->currentMonth, 1)->addMonth();
        $this->currentMonth = $date->month;
        $this->currentYear = $date->year;
    }

    public function previousMonth()
    {
        $date = Carbon::create((int) $this->currentYear, (int) $this->currentMonth, 1)->subMonth();
        $this->currentMonth = $date->month;
        $this->currentYear = $date->year;
    }

    /**
     * Tukar atau pindahkan slot jadwal piket melalui Drag & Drop di kalender.
     */
    public function swapScheduleSlots(
        int $sourceJadwalId,
        string $targetDate,
        string $targetSlotKey,
        ?int $targetJadwalId = null
    ): void {
        try {
            $result = app(JadwalPiketService::class)->swapOrMoveSlot(
                $sourceJadwalId,
                $targetDate,
                $targetSlotKey,
                $targetJadwalId
            );

            if ($result['action'] !== 'noop') {
                Notification::make()
                    ->title('Jadwal Diperbarui')
                    ->body($result['message'])
                    ->success()
                    ->send();
            }
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal Menukar Jadwal')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function addJadwalAction(): Action
    {
        return Action::make('addJadwal')
            ->label('Atur Jadwal Piket')
            ->modalHeading(fn (array $arguments) => 'Atur Jadwal Piket - ' . Carbon::parse($arguments['tanggal'] ?? now())->translatedFormat('l, d F Y'))
            ->modalSubmitActionLabel('Simpan Jadwal')
            ->modalDescription('Tentukan petugas untuk masing-masing shift (Pagi & Siang) pada tanggal ini.')
            ->form(function (array $arguments) {
                $tanggal = $arguments['tanggal'] ?? now()->format('Y-m-d');
                $allOptions = PegawaiPst::orderBy('nama_pegawai')->pluck('nama_pegawai', 'id');
                $dailySlots = app(JadwalPiketService::class)->getDailySlots($tanggal);

                return [
                    Hidden::make('tanggal')->default($tanggal),
                    \Filament\Schemas\Components\Grid::make(2)
                        ->schema([
                            \Filament\Schemas\Components\Section::make('☀️ Shift Pagi (08.00 - 12.00)')
                                ->description('Piket pelayanan dan pengaduan pagi')
                                ->schema([
                                    Select::make('pagi_pelayanan_id')
                                        ->label('Petugas Pelayanan')
                                        ->options($allOptions)
                                        ->searchable()
                                        ->placeholder('-- Pilih Petugas Pelayanan --')
                                        ->default($dailySlots['pagi_pelayanan_id'] ?? null),
                                    Select::make('pagi_pengaduan_id')
                                        ->label('Petugas Pengaduan / Disabilitas')
                                        ->options($allOptions)
                                        ->searchable()
                                        ->placeholder('-- Pilih Petugas Pengaduan --')
                                        ->default($dailySlots['pagi_pengaduan_id'] ?? null),
                                ]),
                            \Filament\Schemas\Components\Section::make('🌤️ Shift Siang (12.00 - 15.30)')
                                ->description('Piket pelayanan dan pengaduan siang')
                                ->schema([
                                    Select::make('siang_pelayanan_id')
                                        ->label('Petugas Pelayanan')
                                        ->options($allOptions)
                                        ->searchable()
                                        ->placeholder('-- Pilih Petugas Pelayanan --')
                                        ->default($dailySlots['siang_pelayanan_id'] ?? null),
                                    Select::make('siang_pengaduan_id')
                                        ->label('Petugas Pengaduan / Disabilitas')
                                        ->options($allOptions)
                                        ->searchable()
                                        ->placeholder('-- Pilih Petugas Pengaduan --')
                                        ->default($dailySlots['siang_pengaduan_id'] ?? null),
                                ]),
                        ]),
                    Toggle::make('send_whatsapp')
                        ->label('Kirim Notifikasi WhatsApp ke Petugas Baru')
                        ->default(true),
                ];
            })
            ->action(function (array $data, array $arguments) {
                $tanggal = $data['tanggal'] ?? $arguments['tanggal'];
                $service = app(JadwalPiketService::class);

                try {
                    $service->saveDailySlots($tanggal, $data, (bool) ($data['send_whatsapp'] ?? false));
                    Notification::make()
                        ->title('Jadwal Berhasil Disimpan!')
                        ->body('Jadwal piket tanggal ' . Carbon::parse($tanggal)->translatedFormat('d F Y') . ' telah diperbarui.')
                        ->success()
                        ->send();
                } catch (\InvalidArgumentException $e) {
                    Notification::make()
                        ->title('Gagal Menyimpan!')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public function generateRotationAction(): Action
    {
        return Action::make('generateRotation')
            ->label('Rotasi Otomatis (Generate)')
            ->icon('heroicon-o-sparkles')
            ->color('primary')
            ->modalHeading('Generate Rotasi Piket Bulanan')
            ->modalDescription('Sistem menyusun giliran piket secara adil: peran bergantian (Pelayanan ↔ Pengaduan), jarak hari antar tugas terjaga, dan hari libur dilewati.')
            ->modalSubmitActionLabel('Generate Jadwal')
            ->form([
                \Filament\Schemas\Components\Grid::make(2)
                    ->schema([
                        Select::make('bulan')
                            ->label('Bulan')
                            ->options([
                                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                            ])
                            ->default(fn () => (int) $this->currentMonth)
                            ->required(),
                        Select::make('tahun')
                            ->label('Tahun')
                            ->options(collect(range(2025, 2035))->mapWithKeys(fn ($y) => [$y => (string) $y]))
                            ->default(fn () => (int) $this->currentYear)
                            ->required(),
                    ]),
                CheckboxList::make('officer_ids')
                    ->label('Daftar Petugas yang Diikutsertakan')
                    ->options(PegawaiPst::orderBy('nama_pegawai')->pluck('nama_pegawai', 'id'))
                    ->default(PegawaiPst::pluck('id')->toArray())
                    ->columns(2)
                    ->searchable()
                    ->required(),
                Toggle::make('skip_holidays')
                    ->label('Lewati Hari Libur Nasional, Cuti Bersama & WFH/Kegiatan')
                    ->helperText('Tanggal libur resmi SKB 3 Menteri maupun tanggal WFH/kegiatan kustom tidak akan dijadwalkan.')
                    ->default(true),
                Toggle::make('overwrite_existing')
                    ->label('Timpa Jadwal yang Sudah Ada pada Bulan Ini?')
                    ->helperText('Jika dicentang, jadwal lama (termasuk jika ada di hari libur) akan diperbarui ulang.')
                    ->default(false),
            ])
            ->action(function (array $data) {
                $service = app(JadwalPiketService::class);
                try {
                    $targetYear = (int) $data['tahun'];
                    $targetMonth = (int) $data['bulan'];
                    $days = $service->generateMonthlyRotation(
                        $targetYear,
                        $targetMonth,
                        (array) $data['officer_ids'],
                        (bool) ($data['overwrite_existing'] ?? false),
                        (bool) ($data['skip_holidays'] ?? true),
                        true
                    );

                    $this->currentMonth = $targetMonth;
                    $this->currentYear = $targetYear;

                    Notification::make()
                        ->title('Rotasi Otomatis Berhasil!')
                        ->body("Jadwal piket untuk {$days} hari kerja telah berhasil dibuat.")
                        ->success()
                        ->send();
                } catch (\Throwable $e) {
                    Notification::make()
                        ->title('Gagal!')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public function addCustomHolidayAction(): Action
    {
        return Action::make('addCustomHoliday')
            ->label('Tambah Libur / WFH')
            ->icon('heroicon-o-calendar-days')
            ->color('info')
            ->modalHeading('Tambah Hari Libur / WFH / Kegiatan Kantor')
            ->modalDescription('Tambahkan tanggal WFH sekantor, kegiatan dinas, atau libur tambahan di luar tanggal merah resmi.')
            ->modalSubmitActionLabel('Simpan Hari Libur')
            ->form([
                \Filament\Schemas\Components\Grid::make(2)
                    ->schema([
                        DatePicker::make('tanggal_mulai')
                            ->label('Tanggal Mulai')
                            ->default(fn () => Carbon::create((int) $this->currentYear, (int) $this->currentMonth, 1)->format('Y-m-d'))
                            ->required(),
                        DatePicker::make('tanggal_selesai')
                            ->label('Tanggal Selesai (Opsional)')
                            ->helperText('Kosongkan jika hanya 1 hari.'),
                    ]),
                Select::make('jenis')
                    ->label('Kategori')
                    ->options(HariLibur::JENIS_OPTIONS)
                    ->default('wfh')
                    ->required(),
                TextInput::make('nama_libur')
                    ->label('Keterangan / Nama Kegiatan')
                    ->placeholder('Contoh: WFH Sekantor / Rapat Kerja Daerah')
                    ->maxLength(120)
                    ->required(),
                Radio::make('aksi_jadwal')
                    ->label('Penanganan Jadwal Piket yang Sudah Ter-generate')
                    ->options([
                        'clear_only' => 'Kosongkan jadwal hanya pada tanggal libur/WFH ini (jadwal hari lain tetap)',
                        'reshuffle_remaining' => 'Kosongkan tanggal ini & susun ulang rotasi sisa bulan dari tanggal ini hingga akhir bulan',
                        'keep' => 'Tandai libur saja tanpa mengubah jadwal yang sudah ada',
                    ])
                    ->default('clear_only')
                    ->required(),
            ])
            ->action(function (array $data) {
                $start = Carbon::parse($data['tanggal_mulai'])->startOfDay();
                $end = !empty($data['tanggal_selesai'])
                    ? Carbon::parse($data['tanggal_selesai'])->startOfDay()
                    : $start->copy();

                if ($end->lt($start)) {
                    Notification::make()
                        ->title('Rentang Tanggal Tidak Valid')
                        ->body('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.')
                        ->danger()
                        ->send();
                    return;
                }

                $daysSaved = 0;
                $dates = [];
                for ($c = $start->copy(); $c->lte($end); $c->addDay()) {
                    $ymd = $c->format('Y-m-d');
                    $dates[] = $ymd;
                    HariLibur::updateOrCreate(
                        ['tanggal' => $ymd],
                        [
                            'nama_libur' => $data['nama_libur'],
                            'jenis' => $data['jenis'],
                        ]
                    );
                    $daysSaved++;
                }

                app(IndonesianHolidayService::class)->flushCache();
                $service = app(JadwalPiketService::class);
                $aksi = $data['aksi_jadwal'] ?? 'clear_only';
                $extraMsg = '';

                if ($aksi === 'clear_only') {
                    $deleted = 0;
                    foreach ($dates as $ymd) {
                        $deleted += JadwalPiket::whereDate('tanggal', $ymd)->delete();
                    }
                    $extraMsg = " {$deleted} slot piket pada tanggal tersebut dikosongkan.";
                } elseif ($aksi === 'reshuffle_remaining') {
                    // Ambil daftar petugas yang sudah terlibat di bulan tersebut (atau semua petugas jika belum ada)
                    $existingOfficers = JadwalPiket::whereYear('tanggal', $start->year)
                        ->whereMonth('tanggal', $start->month)
                        ->pluck('pegawai_pst_id')
                        ->unique()
                        ->values()
                        ->all();

                    if (count($existingOfficers) < 4) {
                        $existingOfficers = PegawaiPst::orderBy('id')->pluck('id')->all();
                    }

                    $daysRegen = $service->regenerateFromDate($start, $existingOfficers, true, true);
                    $extraMsg = " Sisa {$daysRegen} hari kerja hingga akhir bulan telah dirotasi ulang secara adil.";
                }

                $this->currentMonth = $start->month;
                $this->currentYear = $start->year;

                Notification::make()
                    ->title('Hari Libur / WFH Tersimpan')
                    ->body("{$daysSaved} hari ditandai sebagai {$data['nama_libur']}.{$extraMsg}")
                    ->success()
                    ->send();
            });
    }

    public function deleteCustomHolidayAction(): Action
    {
        return Action::make('deleteCustomHoliday')
            ->label('Hapus Penanda Libur')
            ->requiresConfirmation()
            ->modalHeading('Hapus Penanda Libur / WFH?')
            ->modalDescription('Tanggal ini akan kembali menjadi hari kerja biasa di kalender dan PDF.')
            ->action(function (array $arguments) {
                HariLibur::find($arguments['id'])?->delete();
                app(IndonesianHolidayService::class)->flushCache();

                Notification::make()
                    ->title('Penanda Libur Dihapus')
                    ->success()
                    ->send();
            });
    }

    public function clearHolidaySchedulesAction(): Action
    {
        return Action::make('clearHolidaySchedules')
            ->label('Bersihkan Jadwal Hari Libur')
            ->color('danger')
            ->icon('heroicon-o-trash')
            ->requiresConfirmation()
            ->modalHeading('Hapus Jadwal pada Hari Libur?')
            ->modalDescription(fn () => 'Semua penugasan piket yang jatuh pada tanggal Hari Libur Nasional, Cuti Bersama, atau WFH/Kegiatan di bulan ' . Carbon::create((int) $this->currentYear, (int) $this->currentMonth, 1)->locale('id')->translatedFormat('F Y') . ' akan dihapus.')
            ->modalSubmitActionLabel('Ya, Hapus Jadwal Libur')
            ->action(function () {
                $deleted = app(JadwalPiketService::class)->clearHolidaySchedulesInMonth(
                    (int) $this->currentYear,
                    (int) $this->currentMonth,
                    true
                );

                Notification::make()
                    ->title('Jadwal Hari Libur Dibersihkan')
                    ->body("{$deleted} slot jadwal pada hari libur telah dihapus.")
                    ->success()
                    ->send();
            });
    }

    public function deleteJadwalAction(): Action
    {
        return Action::make('deleteJadwal')
            ->label('Hapus')
            ->requiresConfirmation()
            ->action(function (array $arguments) {
                JadwalPiket::find($arguments['id'])?->delete();
                Notification::make()
                    ->title('Jadwal Dihapus')
                    ->success()
                    ->send();
            });
    }

    public function sendMonthlyWhatsappAction(): Action
    {
        return Action::make('sendMonthlyWhatsapp')
            ->label('Kirim WA Jadwal')
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color('success')
            ->modalHeading(fn () => 'Kirim Rekap Jadwal Piket via WhatsApp — ' . Carbon::create((int) $this->currentYear, (int) $this->currentMonth, 1)->locale('id')->translatedFormat('F Y'))
            ->modalDescription('Setiap petugas menerima 1 pesan WhatsApp berisi daftar lengkap jadwal tugasnya pada bulan ini melalui OpenWA.')
            ->modalSubmitActionLabel('Kirim Sekarang')
            ->form(function () {
                $month = (int) $this->currentMonth;
                $year = (int) $this->currentYear;
                $notifier = app(PiketNotificationService::class);
                $openWa = app(OpenWaService::class);

                $summary = $notifier->getMonthlyRecipientSummary($year, $month);
                $session = $openWa->getSessionStatus();

                $sessionText = $session['ready']
                    ? "Gateway OpenWA aktif: session {$openWa->getSessionId()} ({$session['phone']})"
                    : 'Peringatan: Session OpenWA (' . $openWa->getSessionId() . ') belum ready (' . ($session['status'] ?? $session['error'] ?? 'offline') . ').';

                $missingInfo = empty($summary['missing_phone_names'])
                    ? 'Semua petugas terjadwal sudah memiliki nomor HP.'
                    : 'Belum ada nomor HP (' . count($summary['missing_phone_names']) . '): ' . implode(', ', array_slice($summary['missing_phone_names'], 0, 5)) . (count($summary['missing_phone_names']) > 5 ? ', ...' : '');

                $officerOptions = $summary['grouped']
                    ->mapWithKeys(function (array $entry) {
                        $p = $entry['pegawai'];
                        $count = $entry['jadwals']->count();
                        $hpLabel = $entry['valid_phone'] ? $p->no_hp : 'NO HP KOSONG';

                        return [$p->id => "{$p->nama_pegawai} ({$count} tugas — {$hpLabel})"];
                    })
                    ->all();

                return [
                    \Filament\Schemas\Components\Section::make('Status Kesiapan')
                        ->description("{$sessionText} | Petugas terjadwal: {$summary['total_officers']} orang ({$summary['ready_count']} siap kirim dari {$summary['total_slots']} slot). {$missingInfo}")
                        ->schema([]),
                    Radio::make('target_mode')
                        ->label('Target Pengiriman')
                        ->options([
                            'all' => "Semua petugas terjadwal di {$summary['month_label']} ({$summary['ready_count']} orang siap kirim)",
                            'single' => 'Hanya 1 petugas tertentu',
                            'test' => 'Uji coba kirim 1 contoh pesan ke nomor tes saja',
                        ])
                        ->default('all')
                        ->live()
                        ->required(),
                    Select::make('officer_id')
                        ->label('Pilih Petugas')
                        ->options($officerOptions)
                        ->searchable()
                        ->visible(fn (callable $get) => $get('target_mode') === 'single')
                        ->required(fn (callable $get) => $get('target_mode') === 'single'),
                    TextInput::make('test_phone')
                        ->label('Nomor WA Uji Coba')
                        ->placeholder('Contoh: 085159139960')
                        ->helperText('Akan mengirim 1 contoh rekap jadwal petugas pertama ke nomor ini untuk cek format.')
                        ->tel()
                        ->visible(fn (callable $get) => $get('target_mode') === 'test')
                        ->required(fn (callable $get) => $get('target_mode') === 'test'),
                ];
            })
            ->action(function (array $data) {
                @set_time_limit(180);

                $month = (int) $this->currentMonth;
                $year = (int) $this->currentYear;
                $mode = $data['target_mode'] ?? 'all';

                $openWa = app(OpenWaService::class);
                $session = $openWa->getSessionStatus();
                if (!$session['ready']) {
                    Notification::make()
                        ->title('Session OpenWA Tidak Siap')
                        ->body('Status session ' . $openWa->getSessionId() . ': ' . ($session['status'] ?? $session['error'] ?? 'offline'))
                        ->danger()
                        ->send();

                    return;
                }

                $officerId = $mode === 'single' && !empty($data['officer_id']) ? (int) $data['officer_id'] : null;
                $testPhone = $mode === 'test' && !empty($data['test_phone']) ? (string) $data['test_phone'] : null;

                $result = app(PiketNotificationService::class)->sendMonthlySummary(
                    $year,
                    $month,
                    $officerId,
                    1,
                    false,
                    $testPhone
                );

                if ($result['total_officers'] === 0) {
                    Notification::make()
                        ->title('Tidak Ada Jadwal')
                        ->body("Belum ada jadwal piket pada bulan {$result['month_label']}.")
                        ->warning()
                        ->send();

                    return;
                }

                $body = "Terkirim: {$result['sent']} | Dilewati: {$result['skipped']} | Gagal: {$result['failed']}.";
                $notif = Notification::make()
                    ->title("Pengiriman WA {$result['month_label']} Selesai")
                    ->body($body);

                if ($result['failed'] > 0) {
                    $notif->warning();
                } else {
                    $notif->success();
                }

                $notif->send();
            });
    }

    protected function getViewData(): array
    {
        $month = (int) $this->currentMonth;
        $year = (int) $this->currentYear;

        $startOfMonth = Carbon::create($year, $month, 1);
        $endOfMonth = $startOfMonth->copy()->endOfMonth();

        $startOfCalendar = $startOfMonth->copy()->startOfWeek(Carbon::SUNDAY);
        $endOfCalendar = $endOfMonth->copy()->endOfWeek(Carbon::SATURDAY);

        $jadwals = JadwalPiket::with('pegawaiPst')
            ->whereBetween('tanggal', [$startOfCalendar->format('Y-m-d'), $endOfCalendar->format('Y-m-d')])
            ->get()
            ->groupBy(fn ($val) => Carbon::parse($val->tanggal)->format('Y-m-d'));

        $holidayService = app(IndonesianHolidayService::class);
        $holidayService->flushCache();
        $days = [];
        $currentDate = $startOfCalendar->copy();
        $holidayScheduleCount = 0;

        while ($currentDate <= $endOfCalendar) {
            $dateString = $currentDate->format('Y-m-d');
            $hariJadwal = $jadwals->get($dateString, collect());
            $isCurrentMonth = $currentDate->month === $month;
            $holidayInfo = $holidayService->getHolidayInfo($currentDate, true);
            $isHoliday = $holidayInfo !== null;

            if ($isCurrentMonth && $isHoliday && $hariJadwal->isNotEmpty()) {
                $holidayScheduleCount += $hariJadwal->count();
            }

            $pagiPelayanan = $hariJadwal->first(fn ($j) => $j->shift === 'Pagi' && $j->jenis_piket === 'Pelayanan');
            $pagiPengaduan = $hariJadwal->first(fn ($j) => $j->shift === 'Pagi' && $j->jenis_piket === 'Pengaduan/Disabilitas');
            $siangPelayanan = $hariJadwal->first(fn ($j) => $j->shift === 'Siang' && $j->jenis_piket === 'Pelayanan');
            $siangPengaduan = $hariJadwal->first(fn ($j) => $j->shift === 'Siang' && $j->jenis_piket === 'Pengaduan/Disabilitas');

            $days[] = [
                'date' => $currentDate->copy(),
                'dateString' => $dateString,
                'isCurrentMonth' => $isCurrentMonth,
                'isWeekend' => $currentDate->isWeekend(),
                'isHoliday' => $isHoliday,
                'holidayName' => $holidayInfo['name'] ?? null,
                'holidayType' => $holidayInfo['type'] ?? null,
                'isCustomHoliday' => $holidayInfo['is_custom'] ?? false,
                'customHolidayId' => $holidayInfo['id'] ?? null,
                'slots' => [
                    'pagi_pelayanan' => $pagiPelayanan,
                    'pagi_pengaduan' => $pagiPengaduan,
                    'siang_pelayanan' => $siangPelayanan,
                    'siang_pengaduan' => $siangPengaduan,
                ],
                'filledCount' => $hariJadwal->count(),
                'isFull' => $hariJadwal->count() >= 4,
            ];
            $currentDate->addDay();
        }

        return [
            'days' => $days,
            'monthName' => $startOfMonth->locale('id')->translatedFormat('F Y'),
            'holidayScheduleCount' => $holidayScheduleCount,
        ];
    }
}
