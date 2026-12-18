<x-filament-widgets::widget>
    <x-filament::card>
        <style>
            .sp-cal-wrapper {
                font-family: inherit;
                width: 100%;
            }
            .sp-cal-header {
                display: flex;
                flex-direction: row;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 0.75rem;
                margin-bottom: 1rem;
                padding-bottom: 0.75rem;
                border-bottom: 1px solid #e5e7eb;
            }
            .sp-cal-selects {
                display: flex;
                align-items: center;
                gap: 0.5rem;
            }
            .sp-cal-select {
                font-size: 1rem;
                font-weight: 700;
                padding: 0.375rem 0.75rem;
                border-radius: 0.5rem;
                border: 1px solid #d1d5db;
                background-color: #ffffff;
                color: #111827;
                cursor: pointer;
            }
            .sp-cal-actions {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 0.5rem;
            }
            .sp-cal-legend {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                font-size: 0.75rem;
                color: #6b7280;
                margin-bottom: 0.75rem;
                gap: 0.5rem;
            }
            .sp-cal-legend-items {
                display: flex;
                align-items: center;
                gap: 1rem;
                flex-wrap: wrap;
            }
            .sp-cal-dot {
                display: inline-block;
                width: 10px;
                height: 10px;
                border-radius: 50%;
                margin-right: 4px;
            }
            .sp-cal-dot-pelayanan {
                background-color: #10b981;
            }
            .sp-cal-dot-pengaduan {
                background-color: #f59e0b;
            }
            .sp-cal-dot-holiday {
                background-color: #ef4444;
            }
            .sp-cal-scroll-area {
                width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                padding-bottom: 0.5rem;
            }
            .sp-cal-grid-canvas {
                min-width: 720px;
                width: 100%;
            }
            .sp-cal-weekdays {
                display: grid;
                grid-template-columns: repeat(7, minmax(0, 1fr));
                gap: 6px;
                text-align: center;
                font-size: 0.8125rem;
                font-weight: 700;
                color: #4b5563;
                margin-bottom: 0.5rem;
            }
            .sp-cal-weekday-item {
                padding: 0.35rem 0;
            }
            .sp-cal-weekday-item.weekend {
                color: #ef4444;
            }
            .sp-cal-days-grid {
                display: grid;
                grid-template-columns: repeat(7, minmax(0, 1fr));
                gap: 6px;
            }
            .sp-cal-cell {
                min-height: 145px;
                border-radius: 0.625rem;
                border: 1px solid #e5e7eb;
                padding: 0.5rem;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                background-color: #ffffff;
                box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
                transition: all 0.15s ease;
            }
            .sp-cal-cell.is-weekend {
                background-color: #fbfbfb;
            }
            .sp-cal-cell.is-holiday {
                background-color: #fff1f2;
                border-color: #fecdd3;
            }
            .sp-cal-cell.not-current-month {
                background-color: #f9fafb;
                opacity: 0.45;
            }
            .sp-cal-cell:hover {
                border-color: #93c5fd;
                box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08);
            }
            .sp-cal-cell-top {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 0.375rem;
                gap: 0.25rem;
            }
            .sp-cal-day-number {
                font-size: 0.8125rem;
                font-weight: 700;
                color: #111827;
            }
            .sp-cal-day-number.weekend,
            .sp-cal-day-number.holiday {
                color: #dc2626;
            }
            .sp-cal-holiday-pill {
                font-size: 0.625rem;
                font-weight: 700;
                color: #991b1b;
                background-color: #fee2e2;
                border: 1px solid #fecaca;
                border-radius: 0.25rem;
                padding: 0.15rem 0.375rem;
                margin-bottom: 0.25rem;
                line-height: 1.2;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.25rem;
            }
            .sp-cal-holiday-pill-text {
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .sp-cal-export-btn {
                display: inline-flex;
                align-items: center;
                gap: 0.375rem;
                background-color: #059669;
                color: #ffffff !important;
                font-size: 0.875rem;
                font-weight: 600;
                line-height: 1.25rem;
                padding: 0.375rem 0.75rem;
                border-radius: 0.5rem;
                border: 1px solid #047857;
                text-decoration: none !important;
                cursor: pointer !important;
                box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
                transition: background-color 0.15s ease, box-shadow 0.15s ease;
            }
            .sp-cal-export-btn:hover {
                background-color: #047857;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.12);
            }
            .sp-cal-edit-trigger {
                font-size: 0.6875rem;
                font-weight: 600;
                color: #2563eb;
                background: transparent;
                border: none;
                cursor: pointer;
                display: flex;
                align-items: center;
                gap: 2px;
                padding: 1px 4px;
                border-radius: 4px;
            }
            .sp-cal-edit-trigger:hover {
                background-color: #eff6ff;
                text-decoration: underline;
            }
            .sp-cal-slots-wrapper {
                display: flex;
                flex-direction: column;
                gap: 0.35rem;
                flex-grow: 1;
                justify-content: center;
            }
            .sp-cal-empty-state {
                width: 100%;
                padding: 0.625rem 0.25rem;
                border: 1px dashed #cbd5e1;
                border-radius: 0.5rem;
                background-color: #f8fafc;
                color: #64748b;
                font-size: 0.6875rem;
                font-weight: 600;
                cursor: pointer;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 0.25rem;
                transition: all 0.15s ease;
            }
            .sp-cal-empty-state:hover {
                border-color: #3b82f6;
                color: #2563eb;
                background-color: #eff6ff;
            }
            .sp-cal-holiday-state {
                text-align: center;
                padding: 0.75rem 0;
                font-size: 0.6875rem;
                color: #94a3b8;
                font-style: italic;
            }
            .sp-cal-shift-block {
                background-color: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 0.375rem;
                padding: 0.25rem 0.375rem;
            }
            .sp-cal-shift-header {
                font-size: 0.625rem;
                font-weight: 800;
                text-transform: uppercase;
                color: #64748b;
                letter-spacing: 0.025em;
                margin-bottom: 0.2rem;
                display: flex;
                align-items: center;
                gap: 0.25rem;
            }
            .sp-cal-slot-row {
                display: flex;
                flex-direction: column;
                gap: 0.2rem;
            }
            .sp-cal-badge {
                font-size: 0.6875rem;
                padding: 0.2rem 0.375rem;
                border-radius: 0.25rem;
                display: flex;
                align-items: center;
                justify-content: space-between;
                line-height: 1.2;
                cursor: grab;
                user-select: none;
                transition: transform 0.1s ease, box-shadow 0.1s ease, opacity 0.15s ease, outline 0.1s ease;
            }
            .sp-cal-badge:active {
                cursor: grabbing;
            }
            .sp-cal-badge.sp-cal-dragging {
                opacity: 0.45;
                transform: scale(0.97);
            }
            .sp-cal-badge.sp-cal-drop-target {
                outline: 1px dashed #93c5fd;
            }
            .sp-cal-badge.sp-cal-drop-hover {
                outline: 2px solid #2563eb !important;
                box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
                transform: scale(1.02);
            }
            .sp-cal-empty-dropzone {
                font-size: 0.625rem;
                font-weight: 600;
                padding: 0.2rem 0.35rem;
                border-radius: 0.25rem;
                border: 1px dashed #93c5fd;
                background-color: #eff6ff;
                color: #1d4ed8;
                text-align: center;
                transition: all 0.1s ease;
            }
            .sp-cal-empty-dropzone.sp-cal-drop-hover {
                border: 2px solid #2563eb;
                background-color: #dbeafe;
            }
            .sp-cal-badge-pelayanan {
                background-color: #ecfdf5;
                color: #065f46;
                border: 1px solid #a7f3d0;
            }
            .sp-cal-badge-pengaduan {
                background-color: #fffbeb;
                color: #92400e;
                border: 1px solid #fde68a;
            }
            .sp-cal-badge-name {
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                font-weight: 600;
                max-width: 100%;
            }
            .sp-cal-delete-action {
                background: transparent;
                border: none;
                color: #ef4444;
                font-weight: bold;
                cursor: pointer;
                padding: 0 0.25rem;
                font-size: 0.8125rem;
                line-height: 1;
            }
            .sp-cal-delete-action:hover {
                color: #b91c1c;
            }
            .sp-cal-drag-banner {
                display: flex;
                align-items: center;
                justify-content: space-between;
                background-color: #eff6ff;
                border: 1px solid #bfdbfe;
                color: #1e40af;
                border-radius: 0.5rem;
                padding: 0.4rem 0.75rem;
                font-size: 0.75rem;
                font-weight: 600;
                margin-bottom: 0.75rem;
            }
        </style>

        <div
            class="sp-cal-wrapper"
            x-data="{
                dragging: false,
                sourceId: null,
                sourceName: '',
                hoverKey: null,
                startDrag(id, name, evt) {
                    this.dragging = true;
                    this.sourceId = id;
                    this.sourceName = name;
                    if (evt.dataTransfer) {
                        evt.dataTransfer.effectAllowed = 'move';
                        evt.dataTransfer.setData('text/plain', String(id));
                    }
                },
                endDrag() {
                    this.dragging = false;
                    this.sourceId = null;
                    this.sourceName = '';
                    this.hoverKey = null;
                },
                dropOnSlot(dateStr, slotKey, targetId) {
                    const sId = this.sourceId;
                    this.endDrag();
                    if (!sId || (targetId && sId === targetId)) return;
                    $wire.swapScheduleSlots(sId, dateStr, slotKey, targetId);
                }
            }"
        >
            <!-- Header Navigasi & Aksi -->
            <div class="sp-cal-header">
                <div class="sp-cal-selects">
                    <select wire:model.live="currentMonth" class="sp-cal-select">
                        @foreach(range(1, 12) as $m)
                            <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="currentYear" class="sp-cal-select">
                        @foreach(range(2025, 2035) as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sp-cal-actions">
                    <!-- Tombol Export PDF 1 Halaman -->
                    <a
                        wire:key="export-pdf-{{ (int) $currentMonth }}-{{ (int) $currentYear }}"
                        href="{{ route('export.jadwal-piket.pdf', ['bulan' => (int) $currentMonth, 'tahun' => (int) $currentYear]) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="sp-cal-export-btn"
                    >
                        <x-filament::icon icon="heroicon-o-document-arrow-down" style="width: 16px; height: 16px; color: #ffffff;" />
                        <span>Export PDF</span>
                    </a>

                    <!-- Tombol Tambah Libur / WFH -->
                    <x-filament::button
                        wire:click="mountAction('addCustomHoliday')"
                        color="info"
                        size="sm"
                        icon="heroicon-o-calendar-days"
                    >
                        Tambah Libur / WFH
                    </x-filament::button>

                    @if(($holidayScheduleCount ?? 0) > 0)
                        <x-filament::button
                            wire:click="mountAction('clearHolidaySchedules')"
                            color="danger"
                            size="sm"
                            icon="heroicon-o-trash"
                        >
                            Hapus Jadwal Libur ({{ $holidayScheduleCount }})
                        </x-filament::button>
                    @endif

                    <!-- Tombol Kirim WA Jadwal Bulanan -->
                    <x-filament::button
                        wire:click="mountAction('sendMonthlyWhatsapp')"
                        color="success"
                        size="sm"
                        icon="heroicon-o-chat-bubble-left-right"
                    >
                        Kirim WA Jadwal
                    </x-filament::button>

                    <!-- Tombol Generate Rotasi Otomatis -->
                    <x-filament::button
                        wire:click="mountAction('generateRotation')"
                        color="primary"
                        size="sm"
                        icon="heroicon-o-sparkles"
                    >
                        Rotasi Otomatis (Generate)
                    </x-filament::button>

                    <!-- Tombol Edit Mode -->
                    @if($isEditMode)
                        <x-filament::button wire:click="toggleEditMode" color="success" size="sm" icon="heroicon-o-check">
                            Selesai Edit
                        </x-filament::button>
                    @else
                        <x-filament::button wire:click="toggleEditMode" color="warning" size="sm" icon="heroicon-o-pencil-square">
                            Mode Edit
                        </x-filament::button>
                    @endif

                    <x-filament::button wire:click="previousMonth" color="gray" size="sm">
                        &laquo; Bulan Lalu
                    </x-filament::button>
                    <x-filament::button wire:click="nextMonth" color="gray" size="sm">
                        Bulan Depan &raquo;
                    </x-filament::button>
                </div>
            </div>

            <!-- Legend Shift -->
            <div class="sp-cal-legend">
                <div class="sp-cal-legend-items">
                    <span><span class="sp-cal-dot sp-cal-dot-pelayanan"></span> Pelayanan (Pagi/Siang)</span>
                    <span><span class="sp-cal-dot sp-cal-dot-pengaduan"></span> Pengaduan/Disabilitas (Pagi/Siang)</span>
                    <span><span class="sp-cal-dot sp-cal-dot-holiday"></span> Libur / WFH / Kegiatan</span>
                </div>
                <div>
                    <span style="color: #2563eb; font-weight: 600;">Tarik nama petugas (Drag &amp; Drop) untuk tukar jadwal &bull; Klik ikon pensil untuk atur manual</span>
                </div>
            </div>

            <!-- Banner indikator saat drag berlangsung -->
            <div x-show="dragging" x-cloak class="sp-cal-drag-banner">
                <span>Memindahkan / menukar jadwal: <strong x-text="sourceName"></strong> &mdash; lepaskan pada kotak petugas lain atau slot kosong.</span>
            </div>

            <!-- Area Scroll Horizontal untuk Mobile/Tablet -->
            <div class="sp-cal-scroll-area">
                <div class="sp-cal-grid-canvas">
                    <!-- Header Hari (Min - Sab) -->
                    <div class="sp-cal-weekdays">
                        <div class="sp-cal-weekday-item weekend">Min</div>
                        <div class="sp-cal-weekday-item">Sen</div>
                        <div class="sp-cal-weekday-item">Sel</div>
                        <div class="sp-cal-weekday-item">Rab</div>
                        <div class="sp-cal-weekday-item">Kam</div>
                        <div class="sp-cal-weekday-item">Jum</div>
                        <div class="sp-cal-weekday-item weekend">Sab</div>
                    </div>

                    <!-- Grid Kalender 7 Kolom -->
                    <div class="sp-cal-days-grid">
                        @foreach ($days as $day)
                            @php
                                $isWeekend = $day['isWeekend'];
                                $isHoliday = $day['isHoliday'] ?? false;
                                $holidayName = $day['holidayName'] ?? null;
                                $isCustomHoliday = $day['isCustomHoliday'] ?? false;
                                $customHolidayId = $day['customHolidayId'] ?? null;
                                $isCurrentMonth = $day['isCurrentMonth'];
                                $slots = $day['slots'];
                            @endphp
                            <div class="sp-cal-cell {{ $isWeekend ? 'is-weekend' : '' }} {{ ($isCurrentMonth && $isHoliday) ? 'is-holiday' : '' }} {{ !$isCurrentMonth ? 'not-current-month' : '' }}">
                                <!-- Header Cell Tanggal -->
                                <div class="sp-cal-cell-top">
                                    <span class="sp-cal-day-number {{ $isWeekend ? 'weekend' : '' }} {{ ($isCurrentMonth && $isHoliday) ? 'holiday' : '' }}">
                                        {{ $day['date']->format('j') }}
                                    </span>

                                    @if($isEditMode || $day['filledCount'] > 0)
                                        <button
                                            type="button"
                                            wire:click="mountAction('addJadwal', { tanggal: '{{ $day['dateString'] }}' })"
                                            class="sp-cal-edit-trigger"
                                            title="Atur 4 Slot Piket Tanggal {{ $day['dateString'] }}"
                                        >
                                            <x-filament::icon icon="heroicon-m-pencil" style="width: 12px; height: 12px;" />
                                            <span>{{ $day['filledCount'] }}/4</span>
                                        </button>
                                    @endif
                                </div>

                                @if($isCurrentMonth && $isHoliday && $holidayName)
                                    <div class="sp-cal-holiday-pill" title="{{ $holidayName }}">
                                        <span class="sp-cal-holiday-pill-text">{{ $holidayName }}</span>
                                        @if($isCustomHoliday && $customHolidayId)
                                            <button
                                                type="button"
                                                wire:click="mountAction('deleteCustomHoliday', { id: {{ $customHolidayId }} })"
                                                class="sp-cal-delete-action"
                                                title="Hapus penanda libur/WFH ini"
                                            >&times;</button>
                                        @endif
                                    </div>
                                @endif

                                <!-- Slot Kontainer -->
                                <div class="sp-cal-slots-wrapper">
                                    @if($day['filledCount'] === 0 && $isHoliday)
                                        <div class="sp-cal-holiday-state" style="color: #b91c1c; font-weight: 600;">
                                            {{ ($day['holidayType'] ?? '') === 'wfh' ? 'WFH / Libur Piket' : (($day['holidayType'] ?? '') === 'kegiatan' ? 'Kegiatan Kantor' : 'Libur Nasional') }}
                                        </div>
                                    @elseif($day['filledCount'] === 0 && !$isWeekend && $isEditMode)
                                        <button
                                            type="button"
                                            wire:click="mountAction('addJadwal', { tanggal: '{{ $day['dateString'] }}' })"
                                            class="sp-cal-empty-state"
                                        >
                                            <x-filament::icon icon="heroicon-o-plus" style="width: 14px; height: 14px;" />
                                            <span>Isi 4 Slot</span>
                                        </button>
                                    @elseif($day['filledCount'] === 0 && $isWeekend)
                                        <div class="sp-cal-holiday-state">Libur</div>
                                    @else
                                        <!-- Shift Pagi -->
                                        <div class="sp-cal-shift-block">
                                            <div class="sp-cal-shift-header">
                                                <span>☀️ Pagi</span>
                                            </div>
                                            <div class="sp-cal-slot-row">
                                                @foreach(['pagi_pelayanan_id' => ['key' => 'pagi_pelayanan', 'cls' => 'sp-cal-badge-pelayanan', 'label' => 'Pel'], 'pagi_pengaduan_id' => ['key' => 'pagi_pengaduan', 'cls' => 'sp-cal-badge-pengaduan', 'label' => 'Png']] as $slotKey => $meta)
                                                    @php $slotRecord = $slots[$meta['key']] ?? null; @endphp
                                                    @if($slotRecord)
                                                        <div
                                                            draggable="true"
                                                            x-on:dragstart="startDrag({{ $slotRecord->id }}, @js($slotRecord->pegawaiPst->nama_pegawai ?? 'Petugas'), $event)"
                                                            x-on:dragend="endDrag()"
                                                            x-on:dragover.prevent="if (sourceId && sourceId !== {{ $slotRecord->id }}) hoverKey = '{{ $day['dateString'] }}-{{ $slotKey }}'"
                                                            x-on:dragleave="if (hoverKey === '{{ $day['dateString'] }}-{{ $slotKey }}') hoverKey = null"
                                                            x-on:drop.prevent="dropOnSlot('{{ $day['dateString'] }}', '{{ $slotKey }}', {{ $slotRecord->id }})"
                                                            :class="{
                                                                'sp-cal-dragging': sourceId === {{ $slotRecord->id }},
                                                                'sp-cal-drop-target': dragging && sourceId !== {{ $slotRecord->id }},
                                                                'sp-cal-drop-hover': hoverKey === '{{ $day['dateString'] }}-{{ $slotKey }}'
                                                            }"
                                                            class="sp-cal-badge {{ $meta['cls'] }}"
                                                            title="Tarik untuk tukar jadwal | {{ $slotRecord->pegawaiPst->nama_pegawai ?? '-' }}"
                                                        >
                                                            <span class="sp-cal-badge-name">{{ $slotRecord->pegawaiPst->nama_pegawai ?? '-' }}</span>
                                                            @if($isEditMode)
                                                                <button type="button" wire:click="mountAction('deleteJadwal', { id: {{ $slotRecord->id }} })" class="sp-cal-delete-action">&times;</button>
                                                            @endif
                                                        </div>
                                                    @elseif(!$isWeekend && !$isHoliday)
                                                        <div
                                                            x-show="dragging"
                                                            x-cloak
                                                            x-on:dragover.prevent="hoverKey = '{{ $day['dateString'] }}-{{ $slotKey }}'"
                                                            x-on:dragleave="if (hoverKey === '{{ $day['dateString'] }}-{{ $slotKey }}') hoverKey = null"
                                                            x-on:drop.prevent="dropOnSlot('{{ $day['dateString'] }}', '{{ $slotKey }}', null)"
                                                            :class="{ 'sp-cal-drop-hover': hoverKey === '{{ $day['dateString'] }}-{{ $slotKey }}' }"
                                                            class="sp-cal-empty-dropzone"
                                                        >
                                                            + Tarik ({{ $meta['label'] }})
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>

                                        <!-- Shift Siang -->
                                        <div class="sp-cal-shift-block">
                                            <div class="sp-cal-shift-header">
                                                <span>🌤️ Siang</span>
                                            </div>
                                            <div class="sp-cal-slot-row">
                                                @foreach(['siang_pelayanan_id' => ['key' => 'siang_pelayanan', 'cls' => 'sp-cal-badge-pelayanan', 'label' => 'Pel'], 'siang_pengaduan_id' => ['key' => 'siang_pengaduan', 'cls' => 'sp-cal-badge-pengaduan', 'label' => 'Png']] as $slotKey => $meta)
                                                    @php $slotRecord = $slots[$meta['key']] ?? null; @endphp
                                                    @if($slotRecord)
                                                        <div
                                                            draggable="true"
                                                            x-on:dragstart="startDrag({{ $slotRecord->id }}, @js($slotRecord->pegawaiPst->nama_pegawai ?? 'Petugas'), $event)"
                                                            x-on:dragend="endDrag()"
                                                            x-on:dragover.prevent="if (sourceId && sourceId !== {{ $slotRecord->id }}) hoverKey = '{{ $day['dateString'] }}-{{ $slotKey }}'"
                                                            x-on:dragleave="if (hoverKey === '{{ $day['dateString'] }}-{{ $slotKey }}') hoverKey = null"
                                                            x-on:drop.prevent="dropOnSlot('{{ $day['dateString'] }}', '{{ $slotKey }}', {{ $slotRecord->id }})"
                                                            :class="{
                                                                'sp-cal-dragging': sourceId === {{ $slotRecord->id }},
                                                                'sp-cal-drop-target': dragging && sourceId !== {{ $slotRecord->id }},
                                                                'sp-cal-drop-hover': hoverKey === '{{ $day['dateString'] }}-{{ $slotKey }}'
                                                            }"
                                                            class="sp-cal-badge {{ $meta['cls'] }}"
                                                            title="Tarik untuk tukar jadwal | {{ $slotRecord->pegawaiPst->nama_pegawai ?? '-' }}"
                                                        >
                                                            <span class="sp-cal-badge-name">{{ $slotRecord->pegawaiPst->nama_pegawai ?? '-' }}</span>
                                                            @if($isEditMode)
                                                                <button type="button" wire:click="mountAction('deleteJadwal', { id: {{ $slotRecord->id }} })" class="sp-cal-delete-action">&times;</button>
                                                            @endif
                                                        </div>
                                                    @elseif(!$isWeekend && !$isHoliday)
                                                        <div
                                                            x-show="dragging"
                                                            x-cloak
                                                            x-on:dragover.prevent="hoverKey = '{{ $day['dateString'] }}-{{ $slotKey }}'"
                                                            x-on:dragleave="if (hoverKey === '{{ $day['dateString'] }}-{{ $slotKey }}') hoverKey = null"
                                                            x-on:drop.prevent="dropOnSlot('{{ $day['dateString'] }}', '{{ $slotKey }}', null)"
                                                            :class="{ 'sp-cal-drop-hover': hoverKey === '{{ $day['dateString'] }}-{{ $slotKey }}' }"
                                                            class="sp-cal-empty-dropzone"
                                                        >
                                                            + Tarik ({{ $meta['label'] }})
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <x-filament-actions::modals />
        </div>
    </x-filament::card>
</x-filament-widgets::widget>
