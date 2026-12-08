<?php

namespace App\Http\Controllers;

use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\Item;
use App\Providers\RouteServiceProvider;
use App\Services\AdaptiveThresholdService;
use App\Services\FefoService;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    /**
     * Halaman Home: pintasan fitur gudang + ringkasan tugas hari ini (HM1).
     * Role lain langsung diarahkan ke halamannya sendiri.
     */
    public function index()
    {
        if (strtolower(Auth::user()->role) !== 'gudang') {
            return redirect(RouteServiceProvider::redirectByRole());
        }

        return view('home', ['ringkasan' => $this->ringkasanHariIni((int) Auth::id())]);
    }

    /**
     * Angka ringkas untuk kartu "Ringkasan Hari Ini".
     * Dibungkus try/catch: kalau salah satu hitungan gagal, Home tetap tampil tanpa ringkasan.
     * Jumlah dihitung dalam transaksi (bukan unit) karena satuan tiap barang berbeda.
     */
    private function ringkasanHariIni(int $userId): ?array
    {
        try {
            $hariIni = now()->toDateString();

            $transaksiMasuk = BarangMasuk::where('user_id', $userId)
                ->whereDate('tanggal_masuk', $hariIni)->count();
            $transaksiKeluar = BarangKeluar::where('user_id', $userId)
                ->whereDate('tanggal_keluar', $hariIni)->count();

            // Status stok memakai fungsi yang sama dengan Dashboard & Notifikasi
            $layanan = app(AdaptiveThresholdService::class);
            $stokHabis = 0;
            $perluTindakan = 0;
            foreach (Item::where('user_id', $userId)->pluck('kode_barang') as $kode) {
                $status = $layanan->classifyStatus((string) $kode);
                if ($status !== 'aman') {
                    $perluTindakan++;
                }
                if ($status === 'habis') {
                    $stokHabis++;
                }
            }

            $batchKadaluarsa = app(FefoService::class)->sisaPerBatch($userId)
                ->filter(fn ($b) => !empty($b->tanggal_kadaluarsa)
                    && substr((string) $b->tanggal_kadaluarsa, 0, 10) < $hariIni)
                ->count();

            return [
                'transaksi_masuk'  => $transaksiMasuk,
                'transaksi_keluar' => $transaksiKeluar,
                'perlu_tindakan'   => $perluTindakan,
                'stok_habis'       => $stokHabis,
                'batch_kadaluarsa' => $batchKadaluarsa,
            ];
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }
}
