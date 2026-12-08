<?php

namespace App\Exports;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use App\Models\Item;
use App\Services\AdaptiveThresholdService;

class LaporanStokExport implements FromCollection, WithHeadings
{
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function collection()
    {
        $kategori = $this->request->kategori;
        $lokasi   = $this->request->lokasi;

        $items = Item::with([
            'kategori',
            'satuan',
            'barangMasuk.lokasi',
            'barangMasuk.user',
            'barangKeluar'
        ])
        ->where('user_id', auth()->id())
        ->when($kategori, fn($q) => $q->where('id_kategori', $kategori))
        ->when($lokasi, fn($q) => $q->whereHas('barangMasuk', fn($q2) => $q2->where('id_lokasi', $lokasi)))
        ->get();

        $thresholdService = app(AdaptiveThresholdService::class);

        return $items->map(function ($item) use ($thresholdService) {
            $totalMasuk  = $item->barangMasuk->sum('jumlah');
            $totalKeluar = $item->barangKeluar->sum('jumlah_keluar');
            $stokAkhir   = $totalMasuk - $totalKeluar;
            $status      = strtoupper($thresholdService->classifyStatus((string) $item->kode_barang));

            $namaLokasi = $item->barangMasuk->first()?->lokasi->nama_lokasi ?? '-';
            $user       = $item->barangMasuk->first()?->user->username ?? '-';

            return [
                'kode_barang'   => $item->kode_barang,
                'nama_barang'   => $item->nama_barang,
                'lokasi'        => $namaLokasi,
                'kategori'      => $item->kategori->kategori ?? '-',
                'satuan'        => $item->satuan->nama_satuan ?? '-',
                'total_masuk'   => $totalMasuk,
                'total_keluar'  => $totalKeluar,
                'stok_akhir'    => $stokAkhir,
                'status'        => $status,
                'username'      => $user,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Kode Barang',
            'Nama Barang',
            'Lokasi',
            'Kategori',
            'Satuan',
            'Total Masuk',
            'Total Keluar',
            'Stok Akhir',
            'Status',
            'Username',
        ];
    }
}