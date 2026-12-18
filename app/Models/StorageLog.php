<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StorageLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'log_code',
        'laundry_storage_id',
        'handled_by',
        'ironer_name',
        'verified_weight',
        'action_type',
        'logged_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_weight' => 'decimal:2',
            'logged_at' => 'datetime',
        ];
    }

    public function cucian()
    {
        return $this->belongsTo(Cucian::class, 'laundry_storage_id');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}