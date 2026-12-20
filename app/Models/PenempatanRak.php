<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenempatanRak extends Model
{
    use HasFactory;

    protected $table = 'penempatan_rak';

    protected $primaryKey = 'id_penempatan';

    protected $fillable = [
        'id_cucian',
        'id_rak',
        'dicatat_oleh',
        'berat_kg',
        'masuk_rak_pada',
        'keluar_rak_pada',
    ];

    protected function casts(): array
    {
        return [
            'berat_kg' => 'decimal:2',
            'masuk_rak_pada' => 'datetime',
            'keluar_rak_pada' => 'datetime',
        ];
    }

    public function cucian()
    {
        return $this->belongsTo(Cucian::class, 'id_cucian', 'id_cucian');
    }

    public function rak()
    {
        return $this->belongsTo(Rak::class, 'id_rak', 'id_rak');
    }

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function scopeAktif(Builder $query)
    {
        return $query->whereNull('keluar_rak_pada');
    }
}
