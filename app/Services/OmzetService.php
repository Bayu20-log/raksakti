<?php

namespace App\Services;

use App\Models\BarangKeluar;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Satu sumber data Omzet untuk halaman web, PDF, dan Excel supaya angkanya selalu sama.
 *
 * - Hanya barang keluar dengan catatan "Penerimaan Penjualan" yang dihitung.
 * - OM2: periode bawaan 30 hari terakhir kalau tanggal tidak diisi, ditambah HPP, laba, dan margin.
 * - LP-15: rentang tanggal terbalik ditukar otomatis (seperti di Dashboard), bukan menghasilkan 0 data.
 * - Tanggal akhir dibaca sampai 23:59:59 supaya transaksi di hari terakhir ikut terhitung.
 */
class OmzetService
{
    public const CATATAN_PENJUALAN   = 'Penerimaan Penjualan';
    public const PERIODE_BAWAAN_HARI = 30;

    /**
     * @return array{mulai: ?Carbon, selesai: ?Carbon, bawaan: bool, semua: bool, ditukar: bool}
     */
    public function periode(Request $request): array
    {
        if ($request->query('periode') === 'semua') {
            return ['mulai' => null, 'selesai' => null, 'bawaan' => false, 'semua' => true, 'ditukar' => false];
        }

        $mulai   = $this->parseTanggal($request->start_date);
        $selesai = $this->parseTanggal($request->end_date);
        $bawaan  = !$mulai && !$selesai;

        if (!$mulai && !$selesai) {
            $selesai = Carbon::today();
            $mulai   = Carbon::today()->subDays(self::PERIODE_BAWAAN_HARI - 1);
        } elseif (!$selesai) {
            $selesai = Carbon::today();
        } elseif (!$mulai) {
            $mulai = $selesai->copy()->subDays(self::PERIODE_BAWAAN_HARI - 1);
        }

        $ditukar = false;
        if ($mulai->gt($selesai)) {
            [$mulai, $selesai] = [$selesai, $mulai];
            $ditukar = true;
        }

        return [
            'mulai'   => $mulai->copy()->startOfDay(),
            'selesai' => $selesai->copy()->endOfDay(),
            'bawaan'  => $bawaan,
            'semua'   => false,
            'ditukar' => $ditukar,
        ];
    }

    /**
     * Baris omzet sesuai filter + periode.
     *
     * @return array{rows: Collection, periode: array}
     */
    public function ambil(int $userId, Request $request): array
    {
        $periode = $this->periode($request);

        $query = BarangKeluar::with(['item', 'lokasi', 'kondisi'])
            ->where('user_id', $userId)
            ->where('catatan', self::CATATAN_PENJUALAN)
            ->when($request->filled('lokasi'), fn ($q) => $q->where('id_lokasi', $request->lokasi))
            ->when($request->filled('kondisi'), fn ($q) => $q->where('id_kondisi', $request->kondisi))
            ->when($request->filled('search'), function ($q) use ($request) {
                $kata = $request->search;
                $q->whereHas('item', function ($q2) use ($kata) {
                    $q2->where('kode_barang', 'like', "%{$kata}%")
                       ->orWhere('nama_barang', 'like', "%{$kata}%");
                });
            });

        if ($periode['mulai'] && $periode['selesai']) {
            $query->whereBetween('tanggal_keluar', [$periode['mulai'], $periode['selesai']]);
        }

        $rows = $query->get()->map(function ($row) {
            $omzet = $row->jumlah_keluar * $row->harga_jual;
            $hpp   = $row->jumlah_keluar * (float) optional($row->item)->harga_dasar;
            $laba  = $omzet - $hpp;

            return [
                'tanggal'       => $row->tanggal_keluar,
                'nama_barang'   => optional($row->item)->nama_barang ?? '-',
                'lokasi'        => optional($row->lokasi)->nama_lokasi ?? '-',
                'kondisi'       => optional($row->kondisi)->nama_kondisi ?? '-',
                'jumlah_keluar' => $row->jumlah_keluar,
                'harga_jual'    => $row->harga_jual,
                'omzet_item'    => $omzet,
                'hpp'           => $hpp,
                'laba'          => $laba,
                'margin'        => $omzet > 0 ? round($laba / $omzet * 100, 1) : 0,
            ];
        });

        return ['rows' => $rows, 'periode' => $periode];
    }

    /** Ringkasan total untuk kartu di atas tabel dan baris total di PDF/Excel. */
    public function total(Collection $rows): array
    {
        $omzet = $rows->sum('omzet_item');
        $hpp   = $rows->sum('hpp');
        $laba  = $omzet - $hpp;

        return [
            'omzet'  => $omzet,
            'hpp'    => $hpp,
            'laba'   => $laba,
            'margin' => $omzet > 0 ? round($laba / $omzet * 100, 1) : 0,
        ];
    }

    /** Teks periode untuk ditampilkan, mis. "09 Nov 2026 – 08 Des 2026". */
    public function labelPeriode(array $periode): string
    {
        if ($periode['semua']) {
            return 'Semua periode';
        }

        return $periode['mulai']->format('d/m/Y') . ' s/d ' . $periode['selesai']->format('d/m/Y');
    }

    private function parseTanggal($nilai): ?Carbon
    {
        if (!$nilai) {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $nilai)->startOfDay();
            } catch (\Throwable $e) {
                // coba format berikutnya
            }
        }

        return null;
    }
}
