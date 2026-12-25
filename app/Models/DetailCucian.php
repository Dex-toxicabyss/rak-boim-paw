<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailCucian extends Model
{
    protected $table = 'detail_cucian';

    protected $primaryKey = 'id_detail_cucian';

    protected $fillable = [
        'id_cucian',
        'id_layanan',
        'jumlah',
        'tarif_saat_transaksi',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'tarif_saat_transaksi' => 'decimal:2',
        ];
    }

    public function cucian(): BelongsTo
    {
        return $this->belongsTo(Cucian::class, 'id_cucian', 'id_cucian');
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'id_layanan', 'id_layanan');
    }

    /** Preserve four decimal places in each line; round only the final receipt total. */
    public static function calculateSubtotal(string|int|float $quantity, string|int|float $rate): float
    {
        $hundredths = (int) round((float) $quantity * 100);
        $cents = (int) round((float) $rate * 100);

        return ($hundredths * $cents) / 10000;
    }

    public function subtotal(): float
    {
        return self::calculateSubtotal($this->jumlah, $this->tarif_saat_transaksi);
    }
}
