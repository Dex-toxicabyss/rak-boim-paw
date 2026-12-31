<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cucian extends Model
{
    public const STATUS_DIPROSES = 'diproses';

    public const STATUS_SIAP_DIAMBIL = 'siap_diambil';

    public const STATUS_SUDAH_DIAMBIL = 'sudah_diambil';

    public const BAYAR_BELUM_LUNAS = 'belum_lunas';

    public const BAYAR_LUNAS = 'lunas';

    protected $table = 'cucian';

    protected $primaryKey = 'id_cucian';

    protected $fillable = [
        'no_nota',
        'kode_lacak',
        'nama_pelanggan',
        'diterima_oleh',
        'tanggal_masuk',
        'status_cucian',
        'status_bayar',
        'jumlah_bayar',
        'uang_diterima',
        'kembalian',
        'selisih_bayar',
        'refund_diselesaikan_pada',
        'dibayar_pada',
        'waktu_diambil',
        'dihapus_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'datetime',
            'dibayar_pada' => 'datetime',
            'waktu_diambil' => 'datetime',
            'dihapus_pada' => 'datetime',
            'jumlah_bayar' => 'decimal:2',
            'uang_diterima' => 'decimal:2',
            'kembalian' => 'decimal:2',
            'selisih_bayar' => 'decimal:2',
            'refund_diselesaikan_pada' => 'datetime',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailCucian::class, 'id_cucian', 'id_cucian');
    }

    public function diterimaOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }

    public function permintaanHapus(): HasMany
    {
        return $this->hasMany(PermintaanHapus::class, 'id_cucian', 'id_cucian');
    }

    public function penempatan(): HasMany
    {
        return $this->hasMany(PenempatanRak::class, 'id_cucian', 'id_cucian');
    }

    public function penempatanAktif(): HasMany
    {
        return $this->penempatan()->whereNull('keluar_rak_pada');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereNull('dihapus_pada');
    }

    public function totalTagihan(): float
    {
        $total = 0;

        foreach ($this->details as $detail) {
            $total += $detail->subtotal();
        }

        return round($total, 2);
    }

    /**
     * Sisa tagihan yang masih harus dibayar pelanggan (memperhitungkan pembayaran sebelumnya).
     */
    public function amountDue(): float
    {
        if ($this->status_bayar === self::BAYAR_LUNAS) {
            return 0.0;
        }

        $total = $this->totalTagihan();
        $paid = round((float) ($this->jumlah_bayar ?? 0), 2);

        return max(0.0, round($total - $paid, 2));
    }

    /**
     * Kelebihan bayar yang harus dikembalikan ke pelanggan setelah revisi nota menurunkan total.
     */
    public function refundDue(): float
    {
        $diff = round((float) ($this->selisih_bayar ?? 0), 2);

        return $diff > 0 ? $diff : 0.0;
    }

    public function hasPendingRefund(): bool
    {
        return $this->refundDue() > 0 && $this->refund_diselesaikan_pada === null;
    }
}
