<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermintaanHapus extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    protected $table = 'permintaan_hapus';

    protected $primaryKey = 'id_permintaan';

    protected $fillable = [
        'id_cucian',
        'diajukan_oleh',
        'diputuskan_oleh',
        'alasan_pengajuan',
        'status_verifikasi',
        'diajukan_pada',
        'diputuskan_pada',
    ];

    protected function casts(): array
    {
        return [
            'diajukan_pada' => 'datetime',
            'diputuskan_pada' => 'datetime',
        ];
    }

    public function cucian(): BelongsTo
    {
        return $this->belongsTo(Cucian::class, 'id_cucian', 'id_cucian');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }
}
