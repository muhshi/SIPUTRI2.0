<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jadwal Petugas Piket PST - {{ $monthName }}</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 5mm 7mm 4mm 7mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 7.2pt;
            color: #0f172a;
            margin: 0;
            padding: 0;
            line-height: 1.18;
        }

        table {
            border-collapse: collapse;
        }

        /* Header Kop */
        .header-table {
            width: 100%;
            border-bottom: 2.5px solid #005596;
            padding-bottom: 5px;
            margin-bottom: 6px;
        }

        .logo-cell {
            width: 54px;
            vertical-align: middle;
            padding-right: 8px;
        }

        .logo-img {
            width: 50px;
            height: auto;
            display: block;
        }

        .title-cell {
            vertical-align: middle;
        }

        .title-main {
            font-size: 12pt;
            font-weight: bold;
            color: #005596;
            margin: 0;
            letter-spacing: 0.35px;
        }

        .title-sub {
            font-size: 8.5pt;
            font-weight: bold;
            color: #1e293b;
            margin: 2px 0 0 0;
            letter-spacing: 0.2px;
        }

        .meta-cell {
            width: 270px;
            vertical-align: middle;
            text-align: right;
        }

        .meta-box {
            background-color: #f0f7ff;
            border: 1px solid #bfdbfe;
            border-left: 3.5px solid #005596;
            border-radius: 4px;
            padding: 4px 8px;
            font-size: 6.3pt;
            line-height: 1.35;
            color: #1e3a8a;
            text-align: left;
        }

        /* Calendar Grid Table */
        .cal-table {
            width: 100%;
            table-layout: fixed;
            border: 1.2px solid #94a3b8;
        }

        .cal-table th {
            background-color: #005596;
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            padding: 4.5px 4px;
            border: 1px solid #00447a;
            letter-spacing: 0.6px;
        }

        .cal-table td.day-cell {
            border: 1px solid #cbd5e1;
            vertical-align: top;
            padding: 0;
            background-color: #ffffff;
            height: {{ $rowHeightPt ?? 76 }}pt;
        }

        .cal-table td.day-cell.out-month {
            background-color: #f8fafc;
        }

        .cal-table td.day-cell.is-weekend {
            background-color: #fef2f2;
        }

        .cal-table td.day-cell.is-holiday {
            background-color: #fff5f5;
        }

        .day-head {
            width: 100%;
            background-color: #eff6ff;
            border-bottom: 1px solid #dbeafe;
        }

        .is-friday .day-head {
            background-color: #f0f9ff;
        }

        .out-month .day-head {
            background-color: #f1f5f9;
            border-bottom: 1px solid #e2e8f0;
        }

        .is-holiday .day-head {
            background-color: #ffe4e6;
            border-bottom: 1px solid #fecdd3;
        }

        .day-head td {
            padding: 2px 5px;
            font-size: 7.2pt;
            font-weight: bold;
            color: #1e3a8a;
        }

        .out-month .day-head td {
            color: #94a3b8;
            font-weight: normal;
        }

        .is-holiday .day-head td {
            color: #9f1239;
        }

        .friday-tag {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
            border-radius: 2px;
            font-size: 5.4pt;
            font-weight: bold;
            padding: 0.5px 3.5px;
        }

        .holiday-tag {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            border-radius: 2px;
            font-size: 5.4pt;
            font-weight: bold;
            padding: 0.5px 3.5px;
        }

        .cell-body {
            padding: 1.5px 3px 2px 3px;
        }

        .shift-box {
            border: 1px solid #e2e8f0;
            border-radius: 3px;
            margin-top: 1.5px;
            overflow: hidden;
        }

        .shift-box.pagi {
            border-left: 2.5px solid #0284c7;
        }

        .shift-box.siang {
            border-left: 2.5px solid #4f46e5;
            margin-top: 2px;
        }

        .shift-title {
            padding: 1px 4px;
            font-size: 5.6pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.25px;
            background-color: #f8fafc;
            border-bottom: 1px solid #f1f5f9;
        }

        .shift-box.pagi .shift-title {
            color: #0369a1;
            background-color: #f0f9ff;
        }

        .shift-box.siang .shift-title {
            color: #4338ca;
            background-color: #eef2ff;
        }

        .slot-table {
            width: 100%;
        }

        .slot-table td {
            vertical-align: middle;
            padding: 1.2px 2.5px;
        }

        .slot-table tr + tr td {
            border-top: 1px dotted #f1f5f9;
        }

        .slot-badge-col {
            width: 20px;
            padding-left: 3px !important;
            padding-right: 1.5px !important;
        }

        .badge {
            display: inline-block;
            font-size: 5pt;
            font-weight: bold;
            padding: 0.5px 1.5px;
            border-radius: 2px;
            text-align: center;
            width: 17px;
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
            font-size: {{ $hasWeekendSchedules ? '5.5pt' : '6.1pt' }};
            line-height: 1.1;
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

        .cell-center-wrap {
            width: 100%;
            height: {{ max(36, ($rowHeightPt ?? 76) - 18) }}pt;
        }

        .cell-center-wrap td {
            vertical-align: middle;
            text-align: center;
            padding: 4px 6px;
        }

        .out-month-dash {
            color: #cbd5e1;
            font-size: 9pt;
        }

        .empty-day-note {
            color: #94a3b8;
            font-size: 6.5pt;
            font-style: italic;
        }

        .holiday-pill-box {
            background-color: #ffe4e6;
            border: 1px solid #fecdd3;
            border-radius: 4px;
            padding: 5px 6px;
        }

        .holiday-cell-type {
            font-size: 6.3pt;
            font-weight: bold;
            color: #be123c;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 2px;
        }

        .holiday-cell-name {
            font-size: 6.6pt;
            font-weight: bold;
            color: #881337;
            line-height: 1.25;
        }

        /* Footer & Signature */
        .footer-table {
            width: 100%;
            table-layout: fixed;
            margin-top: 6px;
        }

        .legend-cell {
            width: 75%;
            vertical-align: top;
            padding-right: 12px;
        }

        .legend-row {
            font-size: 6.5pt;
            color: #334155;
            margin-bottom: 3px;
        }

        .stats-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 3px solid #64748b;
            border-radius: 3px;
            padding: 3px 6px;
            font-size: 5.7pt;
            color: #334155;
            line-height: 1.32;
            word-wrap: break-word;
        }

        .stat-item {
            white-space: nowrap;
        }

        .stat-sep {
            color: #94a3b8;
            padding: 0 2px;
        }

        .sign-cell {
            width: 25%;
            vertical-align: top;
            text-align: center;
            font-size: 6.8pt;
            color: #1e293b;
        }

        .sign-space {
            height: 22px;
        }

        .sign-name {
            font-weight: bold;
            text-decoration: underline;
            font-size: 7.4pt;
            color: #0f172a;
        }

        .print-meta {
            font-size: 5.6pt;
            color: #64748b;
            font-style: italic;
            margin-top: 3px;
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
                    <strong>Total Terjadwal:</strong> {{ $totalHariTerjadwal }} Hari Kerja ({{ $totalPenugasan }} Slot Petugas)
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
                        @php
                            $isCurr = $cell['isCurrentMonth'];
                            $isHol = $isCurr && ($cell['isHoliday'] ?? false);
                            $holType = $cell['holidayType'] ?? '';
                            $holLabel = match ($holType) {
                                'cuti_bersama' => 'Cuti Bersama',
                                'wfh' => 'WFH Sekantor',
                                'kegiatan' => 'Kegiatan Kantor',
                                'lainnya' => 'Libur Kantor',
                                default => 'Libur Nasional',
                            };
                            $holName = $cell['holidayName'] ?? '';
                        @endphp
                        <td class="day-cell {{ !$isCurr ? 'out-month' : '' }} {{ ($isCurr && $cell['isWeekend']) ? 'is-weekend' : '' }} {{ $isHol ? 'is-holiday' : '' }} {{ ($isCurr && $cell['isFriday']) ? 'is-friday' : '' }}">
                            <table class="day-head">
                                <tr>
                                    <td>{{ $cell['dayNumber'] }} {{ $cell['shortMonth'] }}</td>
                                    <td style="text-align: right;">
                                        @if($isHol)
                                            <span class="holiday-tag">Libur</span>
                                        @elseif($isCurr && $cell['isFriday'])
                                            <span class="friday-tag">Jumat</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            @if(!$isCurr)
                                <table class="cell-center-wrap">
                                    <tr><td><span class="out-month-dash">&mdash;</span></td></tr>
                                </table>
                            @elseif(!$cell['hasAny'] && $isHol)
                                <table class="cell-center-wrap">
                                    <tr>
                                        <td>
                                            <div class="holiday-pill-box">
                                                <div class="holiday-cell-type">{{ $holLabel }}</div>
                                                @if(strtolower(trim($holName)) !== strtolower(trim($holLabel)))
                                                    <div class="holiday-cell-name">{{ $holName }}</div>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                            @elseif(!$cell['hasAny'])
                                <table class="cell-center-wrap">
                                    <tr><td><span class="empty-day-note">Belum dijadwalkan</span></td></tr>
                                </table>
                            @else
                                <div class="cell-body">
                                    <!-- Shift Pagi -->
                                    <div class="shift-box pagi">
                                        <div class="shift-title">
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
                                    </div>

                                    <!-- Shift Siang -->
                                    <div class="shift-box siang">
                                        <div class="shift-title">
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
                                    </div>
                                </div>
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
                    <span class="badge badge-pel" style="width:auto; padding: 0.5px 4px;">PEL</span> Petugas Pelayanan PST
                    &nbsp;&nbsp;
                    <span class="badge badge-png" style="width:auto; padding: 0.5px 4px;">PNG</span> Petugas Pengaduan &amp; Layanan Disabilitas
                </div>
                @if($officerStats->isNotEmpty())
                    <div class="stats-box">
                        <strong>Rekap Penugasan ({{ $officerStats->count() }} Petugas):</strong>
                        @foreach($officerStats as $idx => $stat)
                            <span class="stat-item">{{ $stat['nama'] }} (<strong>{{ $stat['jumlah'] }}x</strong>)</span>@if($idx < $officerStats->count() - 1) <span class="stat-sep">&bull;</span> @endif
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
                <div class="sign-name">Khomarudin</div>
            </td>
        </tr>
    </table>
</body>
</html>
