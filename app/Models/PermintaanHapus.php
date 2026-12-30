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
        'nama_pelanggan_baru',
        'perubahan_layanan',
        'data_sebelumnya',
        'status_verifikasi',
        'diajukan_pada',
        'diputuskan_pada',
    ];

    protected function casts(): array
    {
        return [
            'perubahan_layanan' => 'array',
            'data_sebelumnya' => 'array',
            'diajukan_pada' => 'datetime',
            'diputuskan_pada' => 'datetime',
        ];
    }

    public function hasEditProposal(): bool
    {
        return $this->nama_pelanggan_baru !== null
            || (is_array($this->perubahan_layanan) && $this->perubahan_layanan !== []);
    }

    public function proposedTotal(): ?float
    {
        if (! is_array($this->perubahan_layanan) || $this->perubahan_layanan === []) {
            return null;
        }

        $total = 0.0;
        foreach ($this->perubahan_layanan as $item) {
            $total += DetailCucian::calculateSubtotal(
                $item['jumlah'] ?? 0,
                $item['tarif_saat_transaksi'] ?? 0
            );
        }

        return round($total, 2);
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
