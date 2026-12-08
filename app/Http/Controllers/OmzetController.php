<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BarangKeluar;
use App\Models\Lokasi;
use App\Models\Kondisi;
use App\Services\OmzetService;
use Illuminate\Pagination\LengthAwarePaginator;

class OmzetController extends Controller
{
    public function index(Request $request, OmzetService $omzet)
    {
        $userId  = auth()->id();
        $sortBy  = $request->get('sort_by', 'tanggal');
        $sortDir = $request->get('sort_dir', 'desc') === 'asc' ? 'asc' : 'desc';

        // OM2/LP-15: periode bawaan 30 hari terakhir; rentang terbalik ditukar otomatis
        $hasil   = $omzet->ambil((int) $userId, $request);
        $periode = $hasil['periode'];

        $kolomUrut = ['tanggal', 'nama_barang', 'lokasi', 'kondisi', 'jumlah_keluar', 'harga_jual', 'omzet_item', 'laba', 'margin'];
        if (!in_array($sortBy, $kolomUrut, true)) {
            $sortBy = 'tanggal';
        }

        $data = $hasil['rows']->sortBy(
            fn ($item) => is_numeric($item[$sortBy] ?? null)
                ? $item[$sortBy]
                : strtolower((string) ($item[$sortBy] ?? '')),
            SORT_REGULAR,
            $sortDir === 'desc'
        )->values();

        $total = $omzet->total($data);

        // --- Pagination manual untuk Collection hasil filter (10 per halaman)
        $perPage = max(1, (int) $request->get('per_page', 10));
        $page    = LengthAwarePaginator::resolveCurrentPage();

        $data = new LengthAwarePaginator(
            $data->forPage($page, $perPage)->values(),
            $data->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Opsi filter lokasi & kondisi juga disesuaikan khusus transaksi penjualan
        $penjualan = BarangKeluar::where('user_id', $userId)->where('catatan', OmzetService::CATATAN_PENJUALAN);

        $lokasis  = Lokasi::whereIn('id', (clone $penjualan)->pluck('id_lokasi')->unique())->orderBy('nama_lokasi')->get();
        $kondisis = Kondisi::whereIn('id', (clone $penjualan)->pluck('id_kondisi')->unique())->orderBy('nama_kondisi')->get();

        return view('omzet.index', [
            'data'         => $data,
            'lokasis'      => $lokasis,
            'kondisis'     => $kondisis,
            'total_omzet'  => $total['omzet'],
            'total'        => $total,
            'periode'      => $periode,
            'labelPeriode' => $omzet->labelPeriode($periode),
        ]);
    }
}
