<?php

namespace App\Http\Controllers;

use App\Models\DetailCucian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PublicTrackingController extends Controller
{
    /**
     * Halaman publik pelacakan cucian pelanggan via Kode Lacak (TRK-*) atau Nomor Nota (RB-*).
     */
    public function index(Request $request): View
    {
        $rawKode = $request->query('kode', '');
        $kode = is_string($rawKode) ? trim($rawKode) : '';
        $result = null;

        if ($kode !== '' && Schema::hasTable('cucian')) {
            $needle = strtoupper($kode);
            $notaCol = Schema::hasColumn('cucian', 'no_nota') ? 'no_nota' : 'nomor_nota';

            $row = DB::table('cucian')
                ->when(Schema::hasColumn('cucian', 'dihapus_pada'), fn ($q) => $q->whereNull('dihapus_pada'))
                ->where(function ($query) use ($needle, $notaCol): void {
                    $query->whereRaw('UPPER(kode_lacak) = ?', [$needle])
                        ->orWhereRaw("UPPER({$notaCol}) = ?", [$needle]);
                })
                ->first();

            if ($row) {
                $result = $this->formatTrackingResult($row, $notaCol);
            }
        }

        return view('public.tracking', [
            'kode' => $kode,
            'result' => $result,
        ]);
    }

    /**
     * Susun detail nota, lokasi rak aktif, layanan, dan total tagihan secara defensif.
     *
     * @return array<string, mixed>
     */
    private function formatTrackingResult(object $row, string $notaCol): array
    {
        $idCucian = $row->id_cucian ?? $row->id;
        $rawStatus = strtolower(str_replace(' ', '_', trim((string) ($row->status_cucian ?? 'diproses'))));
        $rawPayment = strtolower(str_replace(' ', '_', trim((string) ($row->status_bayar ?? 'belum_lunas'))));

        $stepIndex = match ($rawStatus) {
            'siap_diambil' => 2,
            'sudah_diambil', 'diambil', 'selesai' => 3,
            default => 1,
        };

        $rackLabel = 'Awaiting Rack Placement';
        if (Schema::hasTable('penempatan_rak') && Schema::hasTable('rak')) {
            $activeRack = DB::table('penempatan_rak as pr')
                ->join('rak as r', 'r.id_rak', '=', 'pr.id_rak')
                ->where('pr.id_cucian', $idCucian)
                ->when(Schema::hasColumn('penempatan_rak', 'keluar_rak_pada'), fn ($q) => $q->whereNull('pr.keluar_rak_pada'))
                ->select(['r.kode_rak', 'r.nama_rak'])
                ->first();

            if ($activeRack) {
                $rackLabel = trim($activeRack->kode_rak.' · '.($activeRack->nama_rak ?? 'Storage Rack'));
            } elseif ($stepIndex === 3) {
                $rackLabel = 'Released (Picked Up)';
            }
        }

        $services = [];
        $totalBill = (float) ($row->jumlah_bayar ?? $row->total_harga ?? 0);

        if (Schema::hasTable('detail_cucian') && Schema::hasTable('layanan')) {
            $qtyCol = Schema::hasColumn('detail_cucian', 'jumlah') ? 'jumlah' : 'jumlah_layanan';
            $rateCol = Schema::hasColumn('detail_cucian', 'tarif_saat_transaksi') ? 'tarif_saat_transaksi' : 'subtotal';
            $details = DB::table('detail_cucian as dc')
                ->join('layanan as l', 'l.id_layanan', '=', 'dc.id_layanan')
                ->where('dc.id_cucian', $idCucian)
                ->select([
                    'l.nama_layanan',
                    'l.satuan',
                    "dc.{$qtyCol} as qty",
                    "dc.{$rateCol} as rate",
                ])
                ->get();

            if ($details->isNotEmpty()) {
                $totalBill = 0.0;
                foreach ($details as $item) {
                    $qty = (float) $item->qty;
                    $sub = $rateCol === 'subtotal' ? (float) $item->rate : DetailCucian::calculateSubtotal($item->qty, $item->rate);
                    $totalBill += $sub;
                    $rawUnit = strtoupper((string) ($item->satuan ?? 'kg'));
                    $unit = match ($rawUnit) {
                        'PCS', 'SATUAN' => 'Pcs',
                        'M', 'METER' => 'm',
                        'TRIP' => 'Trip',
                        default => 'Kg',
                    };
                    $services[] = "{$item->nama_layanan} ({$qty} {$unit})";
                }
            }
        }

        return [
            'nota' => (string) ($row->{$notaCol} ?? '-'),
            'tracking_code' => (string) ($row->kode_lacak ?? '-'),
            'customer_name' => (string) ($row->nama_pelanggan ?? 'Customer'),
            'step_index' => $stepIndex,
            'status_label' => match ($stepIndex) {
                2 => 'Ready for Pickup',
                3 => 'Picked Up',
                default => 'Processing',
            },
            'status_dot' => $stepIndex === 1 ? 'dot-warning' : 'dot-success',
            'is_paid' => $rawPayment === 'lunas' || $rawPayment === 'paid',
            'payment_label' => ($rawPayment === 'lunas' || $rawPayment === 'paid') ? 'Paid' : 'Unpaid',
            'rack_label' => $rackLabel,
            'services_summary' => $services !== [] ? implode(' · ', $services) : 'Laundry Service',
            'total_bill' => $totalBill,
            'picked_up_at' => $row->waktu_diambil ?? null,
        ];
    }
}
