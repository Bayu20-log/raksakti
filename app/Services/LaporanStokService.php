<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Kondisi;
use App\Models\Lokasi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Data Laporan Stok untuk halaman web, PDF, dan Excel (satu sumber supaya selalu sama).
 *
 * - Satu baris = satu produk + lokasi + kondisi.
 * - LP-01/LA1: SEMUA produk milik user tampil, termasuk produk berstok 0 yang belum pernah
 *   bertransaksi, supaya jumlah produk sama dengan Dashboard & Notifikasi.
 * - LA1: tiap baris membawa total stok produk di semua lokasi (stok_total_barang) dan
 *   jumlah baris produk itu (jumlah_baris) untuk subtotal per barang.
 */
class LaporanStokService
{
    /**
     * @param int         $userId
     * @param string|null $nama      potongan nama produk
     * @param string|null $kode      potongan kode produk
     * @param mixed       $lokasiId  id lokasi (produk tanpa transaksi tidak punya lokasi, jadi disembunyikan saat filter lokasi)
     */
    public function bangun(int $userId, ?string $nama = null, ?string $kode = null, $lokasiId = null): Collection
    {
        $layanan = app(AdaptiveThresholdService::class);

        $items = Item::with('satuan')->where('user_id', $userId)->get()->keyBy(fn ($i) => (string) $i->kode_barang);

        $masuk = DB::table('barang_masuks')->where('user_id', $userId)
            ->selectRaw('kode_barang, id_lokasi, id_kondisi, SUM(jumlah) as total, MAX(tanggal_masuk) as terakhir')
            ->groupBy('kode_barang', 'id_lokasi', 'id_kondisi')->get();
        $keluar = DB::table('barang_keluars')->where('user_id', $userId)
            ->selectRaw('kode_barang, id_lokasi, id_kondisi, SUM(jumlah_keluar) as total, MAX(tanggal_keluar) as terakhir')
            ->groupBy('kode_barang', 'id_lokasi', 'id_kondisi')->get();

        $namaLokasi  = Lokasi::pluck('nama_lokasi', 'id');
        $namaKondisi = Kondisi::pluck('nama_kondisi', 'id');

        $kunci = fn ($r) => $r->kode_barang . '|' . $r->id_lokasi . '|' . $r->id_kondisi;
        $masukByKey  = $masuk->keyBy($kunci);
        $keluarByKey = $keluar->keyBy($kunci);

        $rows = collect();
        foreach ($masukByKey->keys()->merge($keluarByKey->keys())->unique() as $k) {
            $m = $masukByKey[$k] ?? null;
            $o = $keluarByKey[$k] ?? null;
            $dasar = $m ?? $o;
            $kodeBarang = (string) $dasar->kode_barang;

            if (!$items->has($kodeBarang)) {
                continue;
            }

            $totalMasuk  = (int) ($m->total ?? 0);
            $totalKeluar = (int) ($o->total ?? 0);

            $rows->push($this->baris($items[$kodeBarang], [
                'lokasi_id'      => $dasar->id_lokasi,
                'lokasi'         => $namaLokasi[$dasar->id_lokasi] ?? '-',
                'kondisi'        => $namaKondisi[$dasar->id_kondisi] ?? '-',
                'total_masuk'    => $totalMasuk,
                'total_keluar'   => $totalKeluar,
                'terakhir_input' => max(strtotime((string) ($m->terakhir ?? '')) ?: 0, strtotime((string) ($o->terakhir ?? '')) ?: 0),
            ]));
        }

        // Produk yang belum pernah bertransaksi tetap ditampilkan dengan stok 0
        $sudahAda = $rows->pluck('kode_barang')->unique()->flip();
        foreach ($items as $kodeBarang => $item) {
            if (!$sudahAda->has($kodeBarang)) {
                $rows->push($this->baris($item, [
                    'lokasi_id' => null, 'lokasi' => '-', 'kondisi' => '-',
                    'total_masuk' => 0, 'total_keluar' => 0,
                    'terakhir_input' => optional($item->created_at)->timestamp ?? 0,
                ]));
            }
        }

        // Status, total produk, dan jumlah baris per produk (dihitung sekali per produk)
        $status = [];
        $total  = [];
        $jumlahBaris = $rows->countBy('kode_barang');
        $batas = DB::table('stock_thresholds')->whereIn('item_id', $rows->pluck('kode_barang')->unique()->all())
            ->pluck('low_threshold', 'item_id');

        $rows = $rows->map(function ($r) use ($layanan, &$status, &$total, $jumlahBaris, $batas) {
            $kodeBarang = $r['kode_barang'];
            $status[$kodeBarang] ??= strtoupper($layanan->classifyStatus($kodeBarang));
            $total[$kodeBarang]  ??= (int) round($layanan->getCurrentStock($kodeBarang));

            $r['status']            = $status[$kodeBarang];
            $r['stok_total_barang'] = $total[$kodeBarang];
            $r['jumlah_baris']      = $jumlahBaris[$kodeBarang] ?? 1;
            $r['batas_rendah']      = (float) ($batas[$kodeBarang] ?? 0);
            return $r;
        });

        return $rows
            ->filter(fn ($r) => !$nama || str_contains(mb_strtolower($r['nama_barang']), mb_strtolower($nama)))
            ->filter(fn ($r) => !$kode || str_contains(mb_strtolower((string) $r['kode_barang']), mb_strtolower($kode)))
            ->filter(fn ($r) => !$lokasiId || $r['lokasi_id'] == $lokasiId)
            ->values();
    }

    private function baris(Item $item, array $isi): array
    {
        $isi['stok_akhir'] = $isi['total_masuk'] - $isi['total_keluar'];

        return array_merge([
            'kode_barang'  => (string) $item->kode_barang,
            'nama_barang'  => $item->nama_barang,
            'satuan'       => optional($item->satuan)->nama_satuan ?? '-',
            'harga_dasar'  => $item->harga_dasar ?? 0,
            'stok_minimum' => $item->stok_minimum ?? 0,
        ], $isi);
    }
}
