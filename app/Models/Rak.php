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

    public function penempatan()
    {
        return $this->hasMany(PenempatanRak::class, 'id_rak', 'id_rak');
    }

    public function penempatanAktif()
    {
        return $this->hasMany(PenempatanRak::class, 'id_rak', 'id_rak')
            ->whereNull('keluar_rak_pada');
    }
}
