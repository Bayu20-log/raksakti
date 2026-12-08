<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Item;
use App\Models\BarangMasuk;
use App\Models\BarangKeluar;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\LaporanStokExport;
use App\Exports\LaporanArusExport;
use App\Exports\OmzetExport;
use App\Exports\LaporanAsetExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class ExportController extends Controller
{
    public function exportPdf(Request $request)
    {
        $user         = auth()->user();
        $nama         = $request->nama_barang;
        $kode         = $request->kode_barang;
        $lokasiId     = $request->lokasi;
        $statusFilter = strtoupper((string) $request->get('status'));
        if (!in_array($statusFilter, ['HABIS', 'KRITIS', 'RENDAH', 'AMAN'], true)) {
            $statusFilter = null;
        }
        $filterAktif = $request->get('filter') === 'perlu_tindakan';

        // Ambil nama lokasi jika ID tersedia
        $lokasiNama = null;
        if ($lokasiId) {
            $lokasiModel = \App\Models\Lokasi::find($lokasiId);
            $lokasiNama  = $lokasiModel ? $lokasiModel->nama_lokasi : null;
        }

        // Data stok dari service yang sama dengan halaman web (semua produk, termasuk stok 0)
        $data = app(\App\Services\LaporanStokService::class)->bangun((int) $user->id, $nama, $kode, $lokasiId);

        // Terapkan filter "perlu_tindakan" atau filter status jika dipilih di web
        if ($filterAktif) {
            $data = $data->filter(fn ($item) => $item['status'] !== 'AMAN')->values();
        }
        if ($statusFilter) {
            $data = $data->filter(fn ($item) => $item['status'] === $statusFilter)->values();
        }

        // Urutkan sama persis dengan tampilan web (kolom yang diklik / default terbaru di atas)
        $data = $this->urutkanLaporanStok($data, $request);

        // Ambil periode
        $tanggalAwal  = \App\Models\BarangMasuk::where('user_id', $user->id)->min('tanggal_masuk') ?? now();
        $tanggalAkhir = now();
        $tanggalCetak = now()->format('d/m/Y H:i:s');

        // Tambahkan lokasi dan status ke daftar filters
        $filters = [
            'Nama Barang' => $nama,
            'Kode Barang' => $kode,
            'Lokasi'      => $lokasiNama,
            'Status Stok' => $statusFilter ?: ($filterAktif ? 'Perlu Tindakan' : null),
        ];

        return Pdf::loadView('laporan.print', [
            'data'         => $data,
            'nama'         => $user->name,
            'username'     => $user->username,
            'tanggalAwal'  => Carbon::parse($tanggalAwal)->format('d/m/Y'),
            'tanggalAkhir' => Carbon::parse($tanggalAkhir)->format('d/m/Y'),
            'tanggalCetak' => $tanggalCetak,
            'filters'      => $filters,
        ])->stream('laporan_stok_barang.pdf');
    }

    public function exportExcel(Request $request)
    {
        $userId       = auth()->id();
        $nama         = $request->nama_barang;
        $kode         = $request->kode_barang;
        $lokasiId     = $request->lokasi;
        $statusFilter = strtoupper((string) $request->get('status'));
        if (!in_array($statusFilter, ['HABIS', 'KRITIS', 'RENDAH', 'AMAN'], true)) {
            $statusFilter = null;
        }
        $filterAktif = $request->get('filter') === 'perlu_tindakan';

        $data = app(\App\Services\LaporanStokService::class)->bangun((int) $userId, $nama, $kode, $lokasiId);

        if ($filterAktif) {
            $data = $data->filter(fn ($item) => $item['status'] !== 'AMAN')->values();
        }
        if ($statusFilter) {
            $data = $data->filter(fn ($item) => $item['status'] === $statusFilter)->values();
        }

        // Urutkan sama persis dengan tampilan web, lalu sisakan hanya kolom yang ada di heading Excel
        $data = $this->urutkanLaporanStok($data, $request)
            ->map(fn ($row) => [
                'kode_barang'       => $row['kode_barang'],
                'nama_barang'       => $row['nama_barang'],
                'satuan'            => $row['satuan'],
                'lokasi'            => $row['lokasi'],
                'kondisi'           => $row['kondisi'],
                'total_masuk'       => $row['total_masuk'],
                'total_keluar'      => $row['total_keluar'],
                'stok_akhir'        => $row['stok_akhir'],
                'stok_total_barang' => $row['stok_total_barang'],
                'status'            => $row['status'],
            ])
            ->values();

        return Excel::download(new \App\Exports\ArrayExport($data->toArray(), ['Kode Barang', 'Nama Barang', 'Satuan', 'Lokasi', 'Kondisi', 'Total Masuk', 'Total Keluar', 'Stok Akhir', 'Total Stok Barang (semua lokasi)', 'Status']), 'laporan_stok_barang.xlsx');
    }

    /**
     * Urutkan data laporan stok untuk PDF/Excel dengan aturan yang SAMA dengan halaman web
     * (LaporanController@index): kolom dari ?sort_by & ?sort_dir, dan kalau belum ada yang
     * dipilih, barang dengan transaksi terbaru di atas.
     */
    private function urutkanLaporanStok(\Illuminate\Support\Collection $data, Request $request): \Illuminate\Support\Collection
    {
        $sortBy  = $request->filled('sort_by') ? $request->sort_by : 'terakhir_input';
        $sortDir = $request->filled('sort_by')
            ? ($request->sort_dir === 'desc' ? 'desc' : 'asc')
            : 'desc';

        return $data->sortBy(function ($item) use ($sortBy) {
            if ($sortBy === 'lokasi') {
                return [$item['lokasi_id'] ?? null, $item['lokasi'] ?? null];
            }

            $value = data_get($item, $sortBy);
            return is_string($value) ? strtolower($value) : $value;
        }, SORT_REGULAR, $sortDir === 'desc')->values();
    }

    public function exportArusPdf(Request $request)
    {
        $user     = auth()->user();
        $start    = $request->start_date;
        $end      = $request->end_date;
        $kategori = $request->kategori;
        $lokasi   = $request->lokasi;
        $search   = $request->search;
        $userId   = $user->id;

        // Ambil data barang masuk
        $arusMasuk = BarangMasuk::with(['item.kategori', 'lokasi'])
            ->where('user_id', $userId)
            ->when($start && $end, fn($q) => $q->whereBetween('tanggal_masuk', [$start, $end]))
            ->get()
            ->filter(function ($masuk) use ($kategori, $lokasi, $search) {
                return (!$kategori || $masuk->item->id_kategori == $kategori)
                    && (!$lokasi || $masuk->id_lokasi == $lokasi)
                    && (!$search || str_contains(strtolower($masuk->item->nama_barang), strtolower($search))
                        || str_contains(strtolower($masuk->item->kode_barang), strtolower($search))
                        || str_contains(strtolower($masuk->pemasok ?? ''), strtolower($search)));
            })
            ->map(function ($masuk) {
                return [
                    'tanggal'     => $masuk->tanggal_masuk,
                    'jenis'       => 'Masuk',
                    'kode_barang' => $masuk->item->kode_barang,
                    'nama_barang' => $masuk->item->nama_barang,
                    'harga_dasar' => $masuk->item->harga_dasar ?? 0,
                    'jumlah'      => $masuk->jumlah,
                    'lokasi'      => $masuk->lokasi->nama_lokasi ?? '-',
                    'pihak'       => is_object($masuk->pemasok) ? ($masuk->pemasok->nama_pemasok ?? '-') : ($masuk->pemasok ?? '-'),
                ];
            });

        // Ambil data barang keluar
        $arusKeluar = BarangKeluar::with(['item.kategori', 'lokasi'])
            ->where('user_id', $userId)
            ->when($start && $end, fn($q) => $q->whereBetween('tanggal_keluar', [$start, $end]))
            ->get()
            ->filter(function ($keluar) use ($kategori, $lokasi, $search) {
                return (!$kategori || $keluar->item->id_kategori == $kategori)
                    && (!$lokasi || $keluar->id_lokasi == $lokasi)
                    && (!$search || str_contains(strtolower($keluar->item->nama_barang), strtolower($search))
                        || str_contains(strtolower($keluar->item->kode_barang), strtolower($search))
                        || str_contains(strtolower($keluar->penerima ?? ''), strtolower($search)));
            })
            ->map(function ($keluar) {
                return [
                    'tanggal'     => $keluar->tanggal_keluar,
                    'jenis'       => 'Keluar',
                    'kode_barang' => $keluar->item->kode_barang,
                    'nama_barang' => $keluar->item->nama_barang,
                    'harga_dasar' => $keluar->item->harga_dasar ?? 0,
                    'jumlah'      => $keluar->jumlah_keluar,
                    'lokasi'      => $keluar->lokasi->nama_lokasi ?? '-',
                    'pihak'       => $keluar->penerima ?? '-',
                ];
            });

        // Gabungkan dan urutkan
        $combined = $arusMasuk->merge($arusKeluar)->sortBy('tanggal')->values();

        // Hitung stok berjalan
        $stokPerBarang = [];
        $enhanced      = collect();

        foreach ($combined as $row) {
            $kode = $row['kode_barang'];
            if (!isset($stokPerBarang[$kode])) $stokPerBarang[$kode] = 0;

            $jumlahMasuk  = $row['jenis'] === 'Masuk' ? $row['jumlah'] : 0;
            $jumlahKeluar = $row['jenis'] === 'Keluar' ? $row['jumlah'] : 0;

            $stokPerBarang[$kode] += $jumlahMasuk - $jumlahKeluar;

            $enhanced->push(array_merge($row, [
                'jumlah_masuk'  => $jumlahMasuk,
                'jumlah_keluar' => $jumlahKeluar,
                'total_barang'  => $stokPerBarang[$kode],
            ]));
        }

        // Ambil tanggal awal & akhir dari data
        $tanggalAwal  = optional($enhanced->min('tanggal')) ? \Carbon\Carbon::parse($enhanced->min('tanggal'))->format('d/m/Y') : '-';
        $tanggalAkhir = now('Asia/Makassar')->format('d/m/Y');

        // Ambil nama kategori dan lokasi (jika ada)
        $namaKategori = optional(\App\Models\Kategori::find($kategori))->nama_kategori;
        $namaLokasi   = optional(\App\Models\Lokasi::find($lokasi))->nama_lokasi;

        // Buat filters untuk ditampilkan di PDF
        $filters = [
            'Kategori'  => $namaKategori,
            'Lokasi'    => $namaLokasi,
            'Pencarian' => $search,
        ];

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('laporan.arus_print', [
            'data'         => $enhanced,
            'username'     => $user->username,
            'nama'         => $user->name,
            'tanggalCetak' => now('Asia/Makassar')->format('d/m/Y H:i:s'),
            'tanggalAwal'  => $tanggalAwal,
            'tanggalAkhir' => $tanggalAkhir,
            'filters'      => $filters,
        ])->stream('laporan_arus_barang.pdf');
    }

    public function exportArusExcel(Request $request)
    {
        return Excel::download(new LaporanArusExport($request), 'laporan_arus_barang.xlsx');
    }

    public function exportOmzetPdf(Request $request)
    {
        $user    = auth()->user();
        $layanan = app(\App\Services\OmzetService::class);
        $hasil   = $layanan->ambil((int) $user->id, $request);
        $periode = $hasil['periode'];

        $data  = $hasil['rows']->sortByDesc('tanggal')->values();
        $total = $layanan->total($data);

        if ($periode['semua']) {
            $tanggalMulai   = $data->min('tanggal') ? Carbon::parse($data->min('tanggal'))->format('d/m/Y') : now('Asia/Makassar')->format('d/m/Y');
            $tanggalSelesai = $data->max('tanggal') ? Carbon::parse($data->max('tanggal'))->format('d/m/Y') : now('Asia/Makassar')->format('d/m/Y');
        } else {
            $tanggalMulai   = $periode['mulai']->format('d/m/Y');
            $tanggalSelesai = $periode['selesai']->format('d/m/Y');
        }

        $filters = [
            'Tanggal Mulai'   => $tanggalMulai,
            'Tanggal Selesai' => $tanggalSelesai,
            'Cari Barang'     => $request->search,
            'Lokasi'          => optional(\App\Models\Lokasi::find($request->lokasi))->nama_lokasi,
            'Kondisi'         => optional(\App\Models\Kondisi::find($request->kondisi))->nama_kondisi,
        ];

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('omzet.print', [
            'data'         => $data,
            'total_omzet'  => $total['omzet'],
            'total'        => $total,
            'username'     => $user->username,
            'nama'         => $user->name,
            'tanggalCetak' => now('Asia/Makassar')->format('d/m/Y H:i:s'),
            'tanggalAwal'  => $tanggalMulai,
            'tanggalAkhir' => $tanggalSelesai,
            'filters'      => $filters,
        ])->stream('laporan_estimasi_omzet.pdf');
    }

    public function exportOmzetExcel(Request $request)
    {
        return Excel::download(new OmzetExport($request), 'laporan_estimasi_omzet.xlsx');
    }

    public function exportAsetExcel(Request $request)
    {
        return Excel::download(new LaporanAsetExport($request), 'laporan_aset.xlsx');
    }

    public function exportAsetPdf(Request $request)
    {
        $export = new LaporanAsetExport($request);
        $data   = $export->collection();

        $itemIds         = \App\Models\Item::pluck('kode_barang');
        $tanggalAwalRaw  = \App\Models\BarangMasuk::whereIn('kode_barang', $itemIds)->min('tanggal_masuk') ?? now();
        $tanggalAkhirRaw = now();

        $tanggalAwal  = \Carbon\Carbon::parse($tanggalAwalRaw)->format('d/m/Y');
        $tanggalAkhir = \Carbon\Carbon::parse($tanggalAkhirRaw)->format('d/m/Y');

        $filters = [
            'Nama Barang'     => $request->nama_barang,
            'Lokasi'          => $request->lokasi,
            'Kondisi'         => $request->kondisi,
            'Tanggal Mulai'   => $tanggalAwal,
            'Tanggal Selesai' => $tanggalAkhir,
        ];

        return Pdf::loadView('aset.aset_print', [
            'data'         => $data,
            'tanggalCetak' => now()->format('d/m/Y H:i:s'),
            'tanggalAwal'  => $tanggalAwal,
            'tanggalAkhir' => $tanggalAkhir,
            'nama'         => auth()->user()->name,
            'username'     => auth()->user()->username,
            'filters'      => $filters,
        ])->stream('laporan_aset.pdf');
    }
}