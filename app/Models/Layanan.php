<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Layanan extends Model
{
    public const KATEGORI_KILOAN = 'kiloan';

    public const KATEGORI_EXPRESS = 'express';

    public const KATEGORI_SATUAN = 'satuan';

    protected $table = 'layanan';

    protected $primaryKey = 'id_layanan';

    protected $fillable = [
        'nama_layanan',
        'kategori',
        'satuan',
        'tarif_aktif',
        'minimal_jumlah',
        'durasi_jam',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tarif_aktif' => 'decimal:2',
            'minimal_jumlah' => 'decimal:2',
            'durasi_jam' => 'integer',
            'aktif' => 'boolean',
        ];
    }
}
