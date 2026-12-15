<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jadwal Petugas Piket PST - {{ $monthName }}</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 6mm 8mm 6mm 8mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 7pt;
            color: #0f172a;
            margin: 0;
            padding: 0;
            line-height: 1.15;
        }

        table {
            border-collapse: collapse;
        }

        /* Header Kop */
        .header-table {
            width: 100%;
            border-bottom: 2px solid #005596;
            padding-bottom: 4px;
            margin-bottom: 5px;
        }

        .logo-cell {
            width: 52px;
            vertical-align: middle;
            padding-right: 6px;
        }

        .logo-img {
            width: 48px;
            height: auto;
            display: block;
        }

        .title-cell {
            vertical-align: middle;
        }

        .title-main {
            font-size: 11pt;
            font-weight: bold;
            color: #005596;
            margin: 0;
            letter-spacing: 0.3px;
        }

        .title-sub {
            font-size: 8pt;
            font-weight: bold;
            color: #1e293b;
            margin: 2px 0 0 0;
        }

        .meta-cell {
            width: 265px;
            vertical-align: middle;
            text-align: right;
        }

        .meta-box {
            background-color: #f0f7ff;
            border: 1px solid #bfdbfe;
            border-radius: 4px;
            padding: 3px 6px;
            font-size: 6pt;
            line-height: 1.3;
            color: #1e3a8a;
            text-align: left;
        }

        /* Calendar Grid Table */
        .cal-table {
            width: 100%;
            table-layout: fixed;
            border: 1px solid #94a3b8;
        }

        .cal-table th {
            background-color: #005596;
            color: #ffffff;
            font-size: 7.2pt;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            padding: 3px 4px;
            border: 1px solid #00447a;
            letter-spacing: 0.4px;
        }

        .cal-table td.day-cell {
            border: 1px solid #cbd5e1;
            vertical-align: top;
            padding: 0;
            background-color: #ffffff;
        }

        .cal-table td.day-cell.out-month {
            background-color: #f8fafc;
        }

        .cal-table td.day-cell.is-weekend {
            background-color: #fef2f2;
        }

        .cal-table td.day-cell.is-holiday {
            background-color: #fff1f2;
        }

        .day-head {
            width: 100%;
            background-color: #eff6ff;
            border-bottom: 1px solid #dbeafe;
        }

        .is-holiday .day-head {
            background-color: #ffe4e6;
            border-bottom: 1px solid #fecdd3;
        }

        .is-holiday .day-head td {
            color: #9f1239;
        }

        .holiday-tag {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            border-radius: 2px;
            font-size: 5pt;
            font-weight: bold;
            padding: 0 3px;
        }

        .holiday-cell-body {
            text-align: center;
            padding: 12px 5px;
        }

        .holiday-cell-type {
            font-size: 6pt;
            font-weight: bold;
            color: #be123c;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 2px;
        }

        .holiday-cell-name {
            font-size: 6.2pt;
            font-weight: bold;
            color: #881337;
            line-height: 1.2;
        }

        .out-month .day-head {
            background-color: #f1f5f9;
            border-bottom: 1px solid #e2e8f0;
        }

        .day-head td {
            padding: 1.5px 4px;
            font-size: 6.8pt;
            font-weight: bold;
            color: #1e3a8a;
        }

        .out-month .day-head td {
            color: #94a3b8;
            font-weight: normal;
        }

        .friday-tag {
            background-color: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
            border-radius: 2px;
            font-size: 5.2pt;
            font-weight: bold;
            padding: 0 3px;
        }

        .shift-title {
            padding: 1px 4px;
            font-size: 5.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            background-color: #f8fafc;
            border-bottom: 1px solid #f1f5f9;
        }

        .shift-title.pagi {
            color: #0369a1;
        }

        .shift-title.siang {
            color: #4338ca;
            border-top: 1px solid #e2e8f0;
        }

        .slot-table {
            width: 100%;
        }

        .slot-table td {
            vertical-align: top;
            padding: 1px 3px 1px 3px;
        }

        .slot-badge-col {
            width: 22px;
            padding-left: 4px !important;
            padding-right: 1px !important;
        }

        .badge {
            display: inline-block;
            font-size: 5pt;
            font-weight: bold;
            padding: 0.5px 2px;
            border-radius: 2px;
            text-align: center;
            width: 18px;
        }

        .badge-pel {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }

        .badge-png {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
        }

        .officer-name {
            font-size: 6.1pt;
            line-height: 1.08;
            color: #0f172a;
            word-wrap: break-word;
        }

        .officer-name.is-pel {
            font-weight: bold;
        }

        .officer-empty {
            font-size: 6pt;
            color: #94a3b8;
            font-style: italic;
        }

        .out-month-note {
            text-align: center;
            color: #cbd5e1;
            font-size: 6pt;
            padding: 10px 4px;
        }

        /* Footer & Signature */
        .footer-table {
            width: 100%;
            margin-top: 4px;
        }

        .legend-cell {
            width: 72%;
            vertical-align: top;
            padding-right: 10px;
        }

        .legend-row {
            font-size: 6.2pt;
            color: #334155;
            margin-bottom: 2px;
        }

        .stats-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 3px;
            padding: 2.5px 5px;
            font-size: 5.7pt;
            color: #475569;
            line-height: 1.25;
        }

        .sign-cell {
            width: 28%;
            vertical-align: top;
            text-align: center;
            font-size: 6.5pt;
            color: #1e293b;
        }

        .sign-space {
            height: 18px;
        }

        .print-meta {
            font-size: 5.5pt;
            color: #64748b;
            font-style: italic;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <table class="header-table">
        <tr>
            @if($logoBase64)
                <td class="logo-cell">
                    <img src="{{ $logoBase64 }}" alt="Logo BPS" class="logo-img">
                </td>
            @endif
            <td class="title-cell">
                <p class="title-main">JADWAL PETUGAS PIKET PELAYANAN STATISTIK TERPADU (PST)</p>
                <p class="title-sub">BADAN PUSAT STATISTIK KABUPATEN DEMAK &mdash; PERIODE: {{ strtoupper($monthName) }}</p>
            </td>
            <td class="meta-cell">
                <div class="meta-box">
                    <strong>Jam Layanan PST:</strong><br>
                    &bull; Sen&ndash;Kam: Pagi 08.00&ndash;12.00 | Siang 12.00&ndash;15.30 WIB<br>
                    &bull; Jumat: Pagi 08.00&ndash;11.30 | Siang 11.30&ndash;15.30 WIB<br>
                    <strong>Total Jadwal:</strong> {{ $totalHariTerjadwal }} Hari ({{ $totalPenugasan }} Slot Petugas)
                </div>
            </td>
        </tr>
    </table>

    <!-- Calendar Table -->
    <table class="cal-table">
        <thead>
            <tr>
                @foreach($dayHeaders as $header)
                    <th style="width: {{ $hasWeekendSchedules ? '14.285%' : '20%' }};">{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($weeks as $week)
                <tr>
                    @foreach($week as $cell)
                        <td class="day-cell {{ !$cell['isCurrentMonth'] ? 'out-month' : '' }} {{ ($cell['isCurrentMonth'] && $cell['isWeekend']) ? 'is-weekend' : '' }} {{ ($cell['isCurrentMonth'] && ($cell['isHoliday'] ?? false)) ? 'is-holiday' : '' }}">
                            <table class="day-head">
                                <tr>
                                    <td>{{ $cell['dayNumber'] }} {{ $cell['shortMonth'] }}</td>
                                    <td style="text-align: right;">
                                        @if($cell['isCurrentMonth'] && ($cell['isHoliday'] ?? false))
                                            <span class="holiday-tag">Libur</span>
                                        @elseif($cell['isCurrentMonth'] && $cell['isFriday'])
                                            <span class="friday-tag">Jumat</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            @if(!$cell['isCurrentMonth'])
                                <div class="out-month-note">&mdash;</div>
                            @elseif(!$cell['hasAny'] && ($cell['isHoliday'] ?? false))
                                <div class="holiday-cell-body">
                                    <div class="holiday-cell-type">
                                        {{
                                            match ($cell['holidayType'] ?? '') {
                                                'cuti_bersama' => 'Cuti Bersama',
                                                'wfh' => 'WFH Sekantor',
                                                'kegiatan' => 'Kegiatan Kantor',
                                                'lainnya' => 'Libur Kantor',
                                                default => 'Libur Nasional',
                                            }
                                        }}
                                    </div>
                                    <div class="holiday-cell-name">{{ $cell['holidayName'] }}</div>
                                </div>
                            @elseif(!$cell['hasAny'])
                                <div class="out-month-note" style="color: #94a3b8;">Belum dijadwalkan</div>
                            @else
                                <!-- Shift Pagi -->
                                <div class="shift-title pagi">
                                    PAGI ({{ $cell['isFriday'] ? '08.00-11.30' : '08.00-12.00' }})
                                </div>
                                <table class="slot-table">
                                    <tr>
                                        <td class="slot-badge-col"><span class="badge badge-pel">PEL</span></td>
                                        <td>
                                            @if($cell['pagi_pelayanan'])
                                                <div class="officer-name is-pel">{{ $cell['pagi_pelayanan'] }}</div>
                                            @else
                                                <div class="officer-empty">-</div>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="slot-badge-col"><span class="badge badge-png">PNG</span></td>
                                        <td>
                                            @if($cell['pagi_pengaduan'])
                                                <div class="officer-name">{{ $cell['pagi_pengaduan'] }}</div>
                                            @else
                                                <div class="officer-empty">-</div>
                                            @endif
                                        </td>
                                    </tr>
                                </table>

                                <!-- Shift Siang -->
                                <div class="shift-title siang">
                                    SIANG ({{ $cell['isFriday'] ? '11.30-15.30' : '12.00-15.30' }})
                                </div>
                                <table class="slot-table">
                                    <tr>
                                        <td class="slot-badge-col"><span class="badge badge-pel">PEL</span></td>
                                        <td>
                                            @if($cell['siang_pelayanan'])
                                                <div class="officer-name is-pel">{{ $cell['siang_pelayanan'] }}</div>
                                            @else
                                                <div class="officer-empty">-</div>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="slot-badge-col"><span class="badge badge-png">PNG</span></td>
                                        <td>
                                            @if($cell['siang_pengaduan'])
                                                <div class="officer-name">{{ $cell['siang_pengaduan'] }}</div>
                                            @else
                                                <div class="officer-empty">-</div>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Footer & Legend -->
    <table class="footer-table">
        <tr>
            <td class="legend-cell">
                <div class="legend-row">
                    <strong>Keterangan:</strong>
                    <span class="badge badge-pel" style="width:auto; padding: 0.5px 3px;">PEL</span> Petugas Pelayanan PST
                    &nbsp;&nbsp;
                    <span class="badge badge-png" style="width:auto; padding: 0.5px 3px;">PNG</span> Petugas Pengaduan &amp; Layanan Disabilitas
                </div>
                @if($officerStats->isNotEmpty())
                    <div class="stats-box">
                        <strong>Rekap Penugasan ({{ $officerStats->count() }} Petugas):</strong>
                        @foreach($officerStats as $idx => $stat)
                            {{ $stat['nama'] }} ({{ $stat['jumlah'] }}x){{ $idx < $officerStats->count() - 1 ? ',' : '' }}
                        @endforeach
                    </div>
                @endif
                <div class="print-meta">
                    Dicetak otomatis oleh SIPUTRI 2.0 (Sistem Informasi Pelayanan Umum Terpadu &amp; Terintegrasi) &mdash; BPS Kabupaten Demak
                </div>
            </td>
            <td class="sign-cell">
                <div>Demak, {{ $printedAt }}</div>
                <div>Kepala BPS Kabupaten Demak</div>
                <div class="sign-space"></div>
                <div><strong>Khomarudin</strong></div>
            </td>
        </tr>
    </table>
</body>
</html>
