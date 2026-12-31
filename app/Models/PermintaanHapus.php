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
        'penyesuaian_bayar',
        'status_verifikasi',
        'diajukan_pada',
        'diputuskan_pada',
    ];

    protected function casts(): array
    {
        return [
            'perubahan_layanan' => 'array',
            'data_sebelumnya' => 'array',
            'penyesuaian_bayar' => 'array',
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

    /**
     * Susun perbandingan item layanan sebelum vs sesudah untuk ditampilkan di modal detail Edit Approvals.
     *
     * @return array<int, array{
     *     id_layanan: int,
     *     nama_layanan: string,
     *     satuan: string,
     *     old_qty: float|null,
     *     new_qty: float|null,
     *     old_subtotal: float|null,
     *     new_subtotal: float|null,
     *     tarif: float,
     *     change: string
     * }>
     */
    public function itemDiffs(): array
    {
        if (! is_array($this->perubahan_layanan) || $this->perubahan_layanan === []) {
            return [];
        }

        $before = is_array($this->data_sebelumnya) ? $this->data_sebelumnya : [];
        $oldList = is_array($before['details'] ?? null) ? $before['details'] : [];

        $oldMap = [];
        foreach ($oldList as $line) {
            $id = (int) ($line['id_layanan'] ?? 0);
            if ($id > 0) {
                $oldMap[$id] = $line;
            }
        }

        $newMap = [];
        foreach ($this->perubahan_layanan as $line) {
            $id = (int) ($line['id_layanan'] ?? 0);
            if ($id > 0) {
                $newMap[$id] = $line;
            }
        }

        $allIds = array_values(array_unique(array_merge(array_keys($oldMap), array_keys($newMap))));
        $diffs = [];

        foreach ($allIds as $id) {
            $old = $oldMap[$id] ?? null;
            $new = $newMap[$id] ?? null;
            $oldQty = $old !== null ? round((float) ($old['jumlah'] ?? 0), 2) : null;
            $newQty = $new !== null ? round((float) ($new['jumlah'] ?? 0), 2) : null;
            $oldRate = $old !== null ? (float) ($old['tarif_saat_transaksi'] ?? 0) : null;
            $newRate = $new !== null ? (float) ($new['tarif_saat_transaksi'] ?? 0) : null;
            $oldSub = $old !== null ? round(DetailCucian::calculateSubtotal($oldQty, $oldRate), 2) : null;
            $newSub = $new !== null ? round(DetailCucian::calculateSubtotal($newQty, $newRate), 2) : null;

            $change = match (true) {
                $old === null && $new !== null => 'added',
                $old !== null && $new === null => 'removed',
                $oldQty !== $newQty || $oldRate !== $newRate => 'updated',
                default => 'unchanged',
            };

            $diffs[] = [
                'id_layanan' => $id,
                'nama_layanan' => (string) ($new['nama_layanan'] ?? $old['nama_layanan'] ?? "Service #{$id}"),
                'satuan' => (string) ($new['satuan'] ?? $old['satuan'] ?? ''),
                'old_qty' => $oldQty,
                'new_qty' => $newQty,
                'old_subtotal' => $oldSub,
                'new_subtotal' => $newSub,
                'tarif' => (float) ($newRate ?? $oldRate ?? 0),
                'change' => $change,
            ];
        }

        return $diffs;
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
