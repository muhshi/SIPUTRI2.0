<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HariLibur extends Model
{
    public const JENIS_OPTIONS = [
        'wfh' => 'WFH Sekantor',
        'kegiatan' => 'Kegiatan Kantor / Rapat',
        'cuti_bersama' => 'Cuti Bersama Tambahan',
        'libur_nasional' => 'Hari Libur Nasional',
        'lainnya' => 'Libur / Penyesuaian Lainnya',
    ];

    protected $fillable = [
        'tanggal',
        'nama_libur',
        'jenis',
        'keterangan',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS_OPTIONS[$this->jenis] ?? 'Libur Kantor';
    }
}
