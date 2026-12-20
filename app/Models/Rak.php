<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rak extends Model
{
    protected $table = 'rak';

    protected $primaryKey = 'id_rak';

    protected $fillable = [
        'kode_rak',
        'nama_rak',
        'kapasitas_kg',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kapasitas_kg' => 'decimal:2',
            'aktif' => 'boolean',
        ];
    }
}
