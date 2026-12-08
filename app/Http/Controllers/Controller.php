<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * Hitung berapa produk dan transaksi yang memakai satu entri master data (MD1),
     * untuk ditampilkan di dialog konfirmasi hapus.
     *
     * @param string $jenis 'lokasi' | 'kondisi' (dipakai langsung di transaksi)
     *                      'kategori' | 'satuan' (dipakai di produk, lalu transaksinya lewat produk)
     * @return array{produk:int, transaksi:int}
     */
    protected function hitungPemakaianMaster(string $jenis, $id): array
    {
        if (in_array($jenis, ['lokasi', 'kondisi'], true)) {
            $kolom = 'id_' . $jenis;
            $masuk  = DB::table('barang_masuks')->where($kolom, $id);
            $keluar = DB::table('barang_keluars')->where($kolom, $id);

            $produk = (clone $masuk)->pluck('kode_barang')
                ->merge((clone $keluar)->pluck('kode_barang'))
                ->unique()->count();

            return ['produk' => $produk, 'transaksi' => $masuk->count() + $keluar->count()];
        }

        $kodeProduk = DB::table('items')->where('id_' . $jenis, $id)->pluck('kode_barang');

        return [
            'produk'    => $kodeProduk->count(),
            'transaksi' => $kodeProduk->isEmpty() ? 0
                : DB::table('barang_masuks')->whereIn('kode_barang', $kodeProduk)->count()
                + DB::table('barang_keluars')->whereIn('kode_barang', $kodeProduk)->count(),
        ];
    }
}
