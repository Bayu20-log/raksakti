<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class DashboardGudangController extends Controller
{
    /**
     * Jenis barang keluar yang BUKAN penjualan/pemakaian.
     * Tidak dihitung di Top 5 Barang Keluar & perputaran Idle Stock.
     */
    private const KELUAR_NON_PENJUALAN = ['Penghapusan', 'Retur', 'Koreksi Pencatatan'];

    /**
     * Tabel "Segera Kadaluarsa" hanya menampilkan batch yang kadaluarsa dalam sekian hari ke depan.
     * Samakan dengan HARI_INFO_SEGERA_KADALUARSA di BarangKeluarController.
     */
    public const HARI_SEGERA_KADALUARSA = 30;

    public function __construct()
    {
        // Paksa nama bulan berbahasa Indonesia ("Februari", bukan "February")
        Carbon::setLocale('id');
    }

    public function index(Request $request)
    {
        $userId = Auth::id();

        // DB-03: validasi filter tanggal sebelum data dihitung
        if ($request->filled('date_from') || $request->filled('date_to')) {
            $from  = $this->parseTanggal($request->input('date_from'));
            $to    = $this->parseTanggal($request->input('date_to'));
            // Halaman paginasi direset karena periodenya berubah
            $query = $request->except(['date_from', 'date_to', 'kadaluarsa_page', 'expired_page', 'prio_page', 'idle_page']);

            if (!$from || !$to) {
                return redirect()->route('dashboard.gudang', $query)
                    ->with('info_tanggal', 'Tanggal filter tidak lengkap atau tidak valid, sehingga dashboard menampilkan 30 hari terakhir.');
            }

            if ($from->gt($to)) {
                return redirect()->route('dashboard.gudang', $query + [
                        'date_from' => $to->format('Y-m-d'),
                        'date_to'   => $from->format('Y-m-d'),
                    ])
                    ->with('info_tanggal', 'Tanggal "Dari" (' . $from->translatedFormat('j F Y') . ') lebih besar dari "Sampai" ('
                        . $to->translatedFormat('j F Y') . '), sehingga tanggal ditukar otomatis.');
            }
        }

        // --- PENYESUAIAN DETEKSI DATA TERAKHIR DINAMIS ---
        $lastMasuk = DB::table('barang_masuks')->where('user_id', $userId)->max('tanggal_masuk');

        if ($lastMasuk) {
            $latestCarbon  = Carbon::parse($lastMasuk);
            $lastDataFrom  = $latestCarbon->copy()->startOfMonth()->format('Y-m-d');
            $lastDataTo    = $latestCarbon->copy()->endOfMonth()->format('Y-m-d');
            $lastDataLabel = 'Data Terakhir (' . $latestCarbon->translatedFormat('F Y') . ')';
        } else {
            $lastDataFrom  = date('Y-m-01');
            $lastDataTo    = date('Y-m-t');
            $lastDataLabel = 'Data Terakhir';
        }

        [$dateFrom, $dateTo] = $this->resolvePeriode($request);
        
        // 1. Stok kritis (di bawah/sama dengan minimum) — dipakai utk Prioritas Tindakan
        $stokMinimum = DB::table('items')
            ->leftJoin('barang_masuks', function ($join) use ($userId) {
                $join->on('items.kode_barang', '=', 'barang_masuks.kode_barang')
                     ->where('barang_masuks.user_id', $userId);
            })
            ->leftJoin('barang_keluars', function ($join) use ($userId) {
                $join->on('items.kode_barang', '=', 'barang_keluars.kode_barang')
                     ->where('barang_keluars.user_id', $userId);
            })
            ->select(
                'items.nama_barang',
                'items.stok_minimum',
                DB::raw('COALESCE(SUM(barang_masuks.jumlah), 0) - COALESCE(SUM(barang_keluars.jumlah_keluar), 0) AS total_stok')
            )
            ->groupBy('items.kode_barang', 'items.nama_barang', 'items.stok_minimum')
            ->havingRaw('total_stok <= stok_minimum')
            ->whereNotNull('barang_masuks.id')
            ->get();

        // 2. Kadaluarsa per batch (sisa stok dihitung dengan metode FEFO)
        $sortKadaluarsa = strtolower($request->input('sort_kadaluarsa', 'asc')) === 'desc' ? 'desc' : 'asc';
        $sortExpired    = strtolower($request->input('sort_expired', 'asc')) === 'desc' ? 'desc' : 'asc';
        $hariIni        = Carbon::today()->toDateString();
        $sisaBatch      = $this->getSisaStokPerBatch($userId);

        // 2a. Sudah Kadaluarsa (ASC = paling lama lewat tampil paling atas)
        // Digabung per barang + lokasi + kondisi: satu baris = total semua batch yang sudah
        // kadaluarsa, supaya tombol Musnahkan/Retur cukup sekali dan jumlahnya sama dengan
        // peringatan di form Barang Keluar. Tanggal yang ditampilkan = batch paling lama.
        $sudah = $sisaBatch->filter(fn ($b) => $b->tanggal_kadaluarsa < $hariIni)
            ->groupBy(fn ($b) => $b->kode_barang . '|' . $b->id_lokasi . '|' . $b->id_kondisi)
            ->map(function ($grup) {
                $terlama = $grup->sortBy('tanggal_kadaluarsa')->first();
                $baris   = clone $terlama;

                $baris->sisa                       = $grup->sum('sisa');
                $baris->jumlah_batch               = $grup->count();
                $baris->tanggal_kadaluarsa_terbaru = $grup->max('tanggal_kadaluarsa');
                // Retur ke pemasok hanya diisi otomatis kalau semua batch dari pemasok yang sama
                $baris->nama_pemasok = $grup->pluck('nama_pemasok')->filter()->unique()->count() === 1
                    ? $grup->pluck('nama_pemasok')->filter()->first()
                    : null;

                return $baris;
            })
            ->values();
        $sudah = $sortExpired === 'desc'
            ? $sudah->sortByDesc('tanggal_kadaluarsa')
            : $sudah->sortBy('tanggal_kadaluarsa');

        $sudahKadaluarsa = $this->paginateCollection($sudah->values(), 5, 'expired_page', $request);

        // 2b. Segera Kadaluarsa -> BELUM lewat tanggal kadaluarsa, dan kadaluarsa dalam
        //     HARI_SEGERA_KADALUARSA hari ke depan (sama dengan info di form Barang Keluar)
        $batasSegera = Carbon::today()->addDays(self::HARI_SEGERA_KADALUARSA)->toDateString();
        // Digabung per barang + lokasi + kondisi (sama seperti Sudah Kadaluarsa): sisa = total batch
        // yang kadaluarsa dalam periode ini, tanggal yang ditampilkan = batch terdekat.
        $segera = $sisaBatch->filter(fn ($b) => $b->tanggal_kadaluarsa >= $hariIni
                && substr((string) $b->tanggal_kadaluarsa, 0, 10) <= $batasSegera)
            ->groupBy(fn ($b) => $b->kode_barang . '|' . $b->id_lokasi . '|' . $b->id_kondisi)
            ->map(function ($grup) {
                $terdekat = $grup->sortBy('tanggal_kadaluarsa')->first();
                $baris    = clone $terdekat;

                $baris->sisa                       = $grup->sum('sisa');
                $baris->jumlah_batch               = $grup->count();
                $baris->tanggal_kadaluarsa_terbaru = $grup->max('tanggal_kadaluarsa');

                return $baris;
            })
            ->values();
        $segera = $sortKadaluarsa === 'desc'
            ? $segera->sortByDesc('tanggal_kadaluarsa')
            : $segera->sortBy('tanggal_kadaluarsa');

        $kadaluarsa = $this->paginateCollection($segera->values(), 5, 'kadaluarsa_page', $request);

    // 3. 5 Barang Stok Terendah
        $stokTerendah = DB::table('items')
            ->leftJoin('barang_masuks', function ($join) use ($userId) {
                $join->on('items.kode_barang', '=', 'barang_masuks.kode_barang')
                     ->where('barang_masuks.user_id', $userId);
            })
            ->leftJoin('barang_keluars', function ($join) use ($userId) {
                $join->on('items.kode_barang', '=', 'barang_keluars.kode_barang')
                     ->where('barang_keluars.user_id', $userId);
            })
            ->select(
                'items.nama_barang',
                'items.stok_minimum',
                DB::raw('COALESCE(SUM(barang_masuks.jumlah), 0) - COALESCE(SUM(barang_keluars.jumlah_keluar), 0) AS stok')
            )
            ->groupBy('items.kode_barang', 'items.nama_barang', 'items.stok_minimum')
            ->whereNotNull('barang_masuks.id')
            ->orderBy('stok', 'asc')
            ->limit(5)
            ->get();

        // 4. Idle Stock (barang lama tidak bergerak) + analisis FSN periode 90 hari
        $idleStock  = $this->getIdleStockData($request);
        $periodeFsn = $this->periodeFsn($request);

        // 5. Top 5 Barang Paling Banyak Masuk
        $topMasuk = DB::table('barang_masuks')
            ->join('items', 'barang_masuks.kode_barang', '=', 'items.kode_barang')
            ->where('barang_masuks.user_id', $userId)
            ->select('items.nama_barang', DB::raw('SUM(jumlah) as total'), DB::raw('COUNT(barang_masuks.id) as frekuensi'))
            ->groupBy('barang_masuks.kode_barang', 'items.nama_barang')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        // 6. Top 5 Barang Keluar
        $topKeluar = DB::table('barang_keluars')
            ->join('items', 'barang_keluars.kode_barang', '=', 'items.kode_barang')
            ->where('barang_keluars.user_id', $userId)
            ->whereBetween('barang_keluars.tanggal_keluar', [$dateFrom, $dateTo])
            ->where(fn ($q) => $this->bukanPemusnahanRetur($q, 'barang_keluars.catatan'))
            ->select('items.nama_barang', DB::raw('SUM(jumlah_keluar) as total'), DB::raw('COUNT(barang_keluars.id) as frekuensi'))
            ->groupBy('barang_keluars.kode_barang', 'items.nama_barang')
            ->orderByDesc('total') // <-- Diurutkan berdasarkan jumlah fisik barang keluar
            ->limit(5)
            ->get();

        // 7. Tren Transaksi berdasarkan filter tanggal
        $totalMasukFilter = DB::table('barang_masuks')
            ->where('user_id', $userId)
            ->whereBetween('tanggal_masuk', [$dateFrom, $dateTo])
            ->sum('jumlah');

        $totalKeluarFilter = DB::table('barang_keluars')
            ->where('user_id', $userId)
            ->whereBetween('tanggal_keluar', [$dateFrom, $dateTo])
            ->sum('jumlah_keluar');

        // Jumlah TRANSAKSI (bukan jumlah unit) untuk KPI
        $jumlahTransaksiMasuk = DB::table('barang_masuks')
            ->where('user_id', $userId)
            ->whereBetween('tanggal_masuk', [$dateFrom, $dateTo])
            ->count();

        $jumlahTransaksiKeluar = DB::table('barang_keluars')
            ->where('user_id', $userId)
            ->whereBetween('tanggal_keluar', [$dateFrom, $dateTo])
            ->count();

        // Grafik tren: JUMLAH TRANSAKSI per hari (sama seperti KPI)
        $masukHarian = DB::table('barang_masuks')
            ->where('user_id', $userId)
            ->whereBetween('tanggal_masuk', [$dateFrom, $dateTo])
            ->select(DB::raw('DATE(tanggal_masuk) as tgl'), DB::raw('COUNT(*) as total'))
            ->groupBy('tgl')
            ->pluck('total', 'tgl');

        $keluarHarian = DB::table('barang_keluars')
            ->where('user_id', $userId)
            ->whereBetween('tanggal_keluar', [$dateFrom, $dateTo])
            ->select(DB::raw('DATE(tanggal_keluar) as tgl'), DB::raw('COUNT(*) as total'))
            ->groupBy('tgl')
            ->pluck('total', 'tgl');

        $period = CarbonPeriod::create($dateFrom, $dateTo);
        $trenTransaksi = collect();

        foreach ($period as $date) {
            $tglStr = $date->format('Y-m-d');
            $trenTransaksi->push([
                'label'  => $date->translatedFormat('j F Y'),
                'masuk'  => (int) ($masukHarian[$tglStr] ?? 0),
                'keluar' => (int) ($keluarHarian[$tglStr] ?? 0),
            ]);
        }

        $kpi = [
            'transaksi_masuk'  => $jumlahTransaksiMasuk,
            'transaksi_keluar' => $jumlahTransaksiKeluar,
            'unit_masuk'       => $totalMasukFilter,
            'unit_keluar'      => $totalKeluarFilter,
            'periode'      => $dateFrom->translatedFormat('j F Y') . ' - ' . $dateTo->translatedFormat('j F Y'),        
        ];

        // 8. Prioritas Tindakan
        // Status dihitung dengan aturan yang SAMA dengan Notifikasi Stok (LK-01, LK-02)
        $filterStatus  = strtolower($request->input('filter_status', 'semua'));
        $dataPrioritas = $this->hitungStatusStok($userId);

        // Hanya tampilkan barang yang perlu tindakan: Habis, Kritis, Rendah
        $dataPrioritas = $dataPrioritas->filter(fn ($item) => $item['tag'] !== 'Aman');

        if ($filterStatus !== 'semua') {
            $dataPrioritas = $dataPrioritas->filter(function ($item) use ($filterStatus) {
                return strtolower($item['tag']) === $filterStatus;
            });
        }

        $dataPrioritas = $dataPrioritas->sortBy('urgensi')->values();

        $pagePrio = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage('prio_page');
        $perPagePrio = 5;

        $prioritasTindakan = new \Illuminate\Pagination\LengthAwarePaginator(
            $dataPrioritas->forPage($pagePrio, $perPagePrio)->values(),
            $dataPrioritas->count(),
            $perPagePrio,
            $pagePrio,
            [
                'path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'prio_page',
            ]
        );

        $prioritasTindakan->appends($request->all());

        // 9. Top Pemasok — berdasarkan NILAI pasokan (Rp), bukan unit: satuan barang berbeda-beda
        //    (Ml, pcs, gram), jadi hanya Rupiah yang bisa dijumlah dan dibandingkan secara adil.
        //    Dasar & periode sama dengan halaman Detail Pasokan (kolom Total Nominal & Kontribusi).
        //    total_pasokan = nilai Rp (dipakai grafik donut).
        $semuaPemasok = DB::table('pemasoks')
            ->join('barang_masuks', 'pemasoks.id', '=', 'barang_masuks.id_pemasok')
            ->where('barang_masuks.user_id', '=', $userId)
            ->whereBetween('barang_masuks.tanggal_masuk', [$dateFrom, $dateTo])
            ->select(
                'pemasoks.nama_pemasok',
                DB::raw('COALESCE(SUM(barang_masuks.total_harga), 0) as total_pasokan'),
                DB::raw('COUNT(barang_masuks.id) as total_transaksi'),
                DB::raw('COALESCE(SUM(barang_masuks.jumlah), 0) as total_unit')
            )
            ->groupBy('pemasoks.id', 'pemasoks.nama_pemasok')
            ->orderByDesc('total_pasokan')
            ->orderByDesc('total_unit')
            ->get();

        // Maksimal 5 pemasok; sisanya digabung jadi "Lainnya" supaya total donut tetap 100%
        $topPemasok = $semuaPemasok->take(5)->values();
        if ($semuaPemasok->count() > 5) {
            $sisa = $semuaPemasok->slice(5);
            $topPemasok->push((object) [
                'nama_pemasok'    => 'Lainnya (' . $sisa->count() . ' pemasok)',
                'total_pasokan'   => $sisa->sum('total_pasokan'),
                'total_transaksi' => $sisa->sum('total_transaksi'),
                'total_unit'      => $sisa->sum('total_unit'),
            ]);
        }

        return view('dashboard.gudang', compact(
            'dateFrom', 'dateTo', 'kpi', 'trenTransaksi',
            'topKeluar', 'topMasuk', 'stokTerendah', 'kadaluarsa', 'sudahKadaluarsa', 'prioritasTindakan',
            'idleStock', 'periodeFsn', 'topPemasok', 'sortKadaluarsa', 'sortExpired',
            'lastDataFrom', 'lastDataTo', 'lastDataLabel'
        ));
    }

    /**
     * Periode filter dashboard. Default: 30 hari terakhir (termasuk hari ini).
     */
    private function resolvePeriode(Request $request): array
    {
        $from = $this->parseTanggal($request->input('date_from'));
        $to   = $this->parseTanggal($request->input('date_to'));

        if ($from && $to) {
            // Pengaman untuk export PDF yang dibuka langsung dengan tanggal terbalik
            if ($from->gt($to)) {
                [$from, $to] = [$to, $from];
            }
            return [$from->startOfDay(), $to->endOfDay()];
        }

        return [Carbon::today()->subDays(29)->startOfDay(), Carbon::today()->endOfDay()];
    }

    /**
     * Ubah teks "Y-m-d" menjadi Carbon. Mengembalikan null bila kosong atau tidak valid
     * (misal "abc" atau "2026-02-30"), sehingga tidak memicu error 500.
     */
    private function parseTanggal($value): ?Carbon
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        try {
            $tanggal = Carbon::createFromFormat('!Y-m-d', $value);
            return ($tanggal && $tanggal->format('Y-m-d') === $value) ? $tanggal : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Batas klasifikasi FSN (Fast, Slow, Non-moving) berdasarkan Turn Over Ratio (TOR):
     *   Fast moving : TOR > 3
     *   Slow moving : 1 <= TOR <= 3
     *   Non moving  : TOR < 1
     * Acuan batas: Devarajan & Jayamohan (2016), "Stock control in a Chemical Firm: Combined FSN
     * and XYZ Analysis", Procedia Technology 24, 562-567, doi:10.1016/j.protcy.2016.05.111;
     * batas yang sama dipakai di jurnal-jurnal analisis FSN di Indonesia.
     */
    public const FSN_TOR_FAST = 3;
    public const FSN_TOR_SLOW = 1;

    /**
     * Periode perhitungan TOR untuk FSN (hari). Literatur memakai periode 1 tahun; untuk usaha
     * dengan perputaran cepat (coffee shop) periode ditetapkan 90 hari berdasarkan wawancara
     * dengan pelaku UMKM. Batas TOR (3 dan 1) tetap mengikuti literatur.
     */
    public const FSN_PERIODE_HARI = 90;

    /**
     * Periode FSN: FSN_PERIODE_HARI hari terakhir, berakhir di akhir filter tanggal dashboard
     * (tidak melewati hari ini). Dipakai tabel Idle Stock dan export PDF-nya.
     *
     * @return array{0: Carbon, 1: Carbon}  [awal periode (00:00), akhir periode (23:59:59)]
     */
    public function periodeFsn(Request $request): array
    {
        [, $dateTo] = $this->resolvePeriode($request);

        $akhir = $dateTo->copy()->startOfDay()->lt(Carbon::today()) ? $dateTo->copy()->startOfDay() : Carbon::today();

        return [$akhir->copy()->subDays(self::FSN_PERIODE_HARI - 1)->startOfDay(), $akhir->copy()->endOfDay()];
    }

    /**
     * Pilihan filter kategori FSN di tabel Idle Stock: semua / non / slow / fast.
     * Nilai lain dianggap "semua".
     */
    public function filterFsn(Request $request): string
    {
        $nilai = strtolower((string) $request->input('idle_fsn', 'semua'));

        return in_array($nilai, ['non', 'slow', 'fast'], true) ? $nilai : 'semua';
    }

    /**
     * Idle Stock dengan analisis FSN pada periode FSN_PERIODE_HARI hari (lihat periodeFsn()).
     *
     * - Rata-rata persediaan = (stok awal periode + stok akhir periode) / 2
     * - TOR                  = pemakaian dalam periode / rata-rata persediaan
     * - Pemakaian = barang keluar selain Penghapusan & Retur (bukan pemakaian/penjualan).
     *   Penghapusan & retur tetap mengurangi stok.
     * - "Tidak bergerak" (Days Since Last Movement) = hari sejak barang keluar terakhir s/d
     *   akhir periode; ditampilkan sebagai informasi, tidak dipakai untuk menentukan kategori.
     */
    public function getIdleStockData(Request $request, $isExport = false)
    {
        $userId = Auth::id();

        // Filter kategori FSN (semua / non / slow / fast), menggantikan urutan asc/desc
        $filterFsn = $this->filterFsn($request);
        [, $dateTo] = $this->resolvePeriode($request);

        // Periode FSN (90 hari) dan tanggal acuan = akhir periode (tidak melewati hari ini)
        [$fsnDari, $fsnSampai] = $this->periodeFsn($request);
        $acuan = $fsnSampai->copy()->startOfDay();

        $barangs = DB::table('items')
            ->where('user_id', $userId)
            ->select('kode_barang', 'nama_barang', 'stok_minimum')
            ->get();

        $masuk = DB::table('barang_masuks')
            ->where('user_id', $userId)
            ->where('tanggal_masuk', '<=', $dateTo)
            ->selectRaw('kode_barang, SUM(jumlah) as total, MIN(tanggal_masuk) as pertama')
            ->groupBy('kode_barang')
            ->get()
            ->keyBy('kode_barang');

        // Semua barang keluar (termasuk musnah/retur) mengurangi stok
        $keluarTotal = DB::table('barang_keluars')
            ->where('user_id', $userId)
            ->where('tanggal_keluar', '<=', $dateTo)
            ->selectRaw('kode_barang, SUM(jumlah_keluar) as total')
            ->groupBy('kode_barang')
            ->pluck('total', 'kode_barang');

        // Stok awal periode = transaksi SEBELUM date_from (untuk rata-rata persediaan FSN)
        $masukSebelum = DB::table('barang_masuks')
            ->where('user_id', $userId)
            ->where('tanggal_masuk', '<', $fsnDari)
            ->selectRaw('kode_barang, SUM(jumlah) as total')
            ->groupBy('kode_barang')
            ->pluck('total', 'kode_barang');

        $keluarSebelum = DB::table('barang_keluars')
            ->where('user_id', $userId)
            ->where('tanggal_keluar', '<', $fsnDari)
            ->selectRaw('kode_barang, SUM(jumlah_keluar) as total')
            ->groupBy('kode_barang')
            ->pluck('total', 'kode_barang');

        // Pergerakan = barang keluar selain musnah/retur
        $pergerakan = DB::table('barang_keluars')
            ->where('user_id', $userId)
            ->where('tanggal_keluar', '<=', $dateTo)
            ->where(fn ($q) => $this->bukanPemusnahanRetur($q))
            ->selectRaw(
                'kode_barang, MAX(tanggal_keluar) as terakhir, SUM(CASE WHEN tanggal_keluar >= ? THEN jumlah_keluar ELSE 0 END) as keluar_periode',
                [$fsnDari->toDateString()]
            )
            ->groupBy('kode_barang')
            ->get()
            ->keyBy('kode_barang');

        $filteredCollection = $barangs->map(function ($barang) use ($masuk, $keluarTotal, $masukSebelum, $keluarSebelum, $pergerakan, $acuan) {
            $kode = $barang->kode_barang;

            $dataMasuk   = $masuk[$kode] ?? null;
            $stokSaatIni = max(0, (int) ($dataMasuk->total ?? 0) - (int) ($keluarTotal[$kode] ?? 0));
            $stokAwal    = max(0, (int) ($masukSebelum[$kode] ?? 0) - (int) ($keluarSebelum[$kode] ?? 0));
            $rataPersediaan = ($stokAwal + $stokSaatIni) / 2;

            $gerak         = $pergerakan[$kode] ?? null;
            $keluarPeriode = (int) ($gerak->keluar_periode ?? 0);

            if ($gerak && $gerak->terakhir) {
                $tglTerakhir  = Carbon::parse($gerak->terakhir)->startOfDay();
                $dslm         = (int) $tglTerakhir->diffInDays($acuan);
                $tglKeluarStr = $tglTerakhir->translatedFormat('j F Y');
            } else {
                $dslm         = $dataMasuk ? (int) Carbon::parse($dataMasuk->pertama)->startOfDay()->diffInDays($acuan) : 0;
                $tglKeluarStr = 'Belum Ada Transaksi Keluar';
            }

            // FSN: TOR = pemakaian dalam periode FSN / rata-rata persediaan
            $torPeriode = $rataPersediaan > 0 ? $keluarPeriode / $rataPersediaan : 0;
            $tor        = round($torPeriode, 2);

            if ($tor > self::FSN_TOR_FAST) {
                $kategoriFsn = 'Fast-Moving';
                $badgeColor  = 'success';
            } elseif ($tor >= self::FSN_TOR_SLOW) {
                $kategoriFsn = 'Slow-Moving';
                $badgeColor  = 'warning';
            } else {
                $kategoriFsn = 'Non-Moving (Idle)';
                $badgeColor  = 'danger';
            }

            return [
                'kode_barang'       => $kode,
                'nama_barang'       => $barang->nama_barang,
                'stok'              => $stokSaatIni,
                'stok_awal'         => $stokAwal,
                'rata_persediaan'   => round($rataPersediaan, 2),
                'keluar_periode'    => $keluarPeriode,
                'hari_idle'         => $dslm . ' Hari',
                'hari_idle_num'     => $dslm,
                'terakhir_bergerak' => $tglKeluarStr,
                'tor_periode'       => round($torPeriode, 2),
                'tor'               => $tor,
                'kategori_fsn'      => $kategoriFsn,
                'badge_color'       => $badgeColor,
            ];
        })
        ->filter(function ($row) {
            return $row['stok'] > 0;
        });

        // Filter kategori FSN yang dipilih di dropdown
        $warnaFsn = ['non' => 'danger', 'slow' => 'warning', 'fast' => 'success'];
        if (isset($warnaFsn[$filterFsn])) {
            $filteredCollection = $filteredCollection->where('badge_color', $warnaFsn[$filterFsn]);
        }

        // Urutan otomatis: Non-Moving dulu, lalu Slow, lalu Fast (yang paling perlu ditindaklanjuti
        // di atas); dalam kategori yang sama, yang paling lama tidak bergerak di atas.
        $urutanFsn = ['danger' => 1, 'warning' => 2, 'success' => 3];
        $filteredCollection = $filteredCollection
            ->sort(function ($a, $b) use ($urutanFsn) {
                return [$urutanFsn[$a['badge_color']] ?? 9, -$a['hari_idle_num']]
                   <=> [$urutanFsn[$b['badge_color']] ?? 9, -$b['hari_idle_num']];
            })
            ->values();

        if ($isExport) {
            return $filteredCollection;
        }

        $perPage = 5;
        $currentPage = LengthAwarePaginator::resolveCurrentPage('idle_page');
        $currentPageItems = $filteredCollection->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $paginatedItems = new LengthAwarePaginator(
            $currentPageItems,
            $filteredCollection->count(),
            $perPage,
            $currentPage,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'idle_page',
            ]
        );

        return $paginatedItems->appends($request->all());
    }

    /**
     * Sisa stok tiap batch barang masuk (FEFO penuh).
     *
     * Sisa = jumlah masuk batch - barang keluar yang TERCATAT mengambil batch itu
     * (tabel barang_keluar_batches, lewat FefoService). Barang keluar lama yang belum punya
     * catatan batch dikurangkan dari batch yang kadaluarsanya paling dekat (perkiraan FEFO).
     * Hanya batch yang punya tanggal kadaluarsa yang dikembalikan.
     */
    private function getSisaStokPerBatch($userId)
    {
        return app(\App\Services\FefoService::class)
            ->sisaPerBatch((int) $userId)
            ->filter(fn ($b) => !empty($b->tanggal_kadaluarsa))
            ->values();
    }

    private function paginateCollection($items, int $perPage, string $pageName, Request $request)
    {
        $page = LengthAwarePaginator::resolveCurrentPage($pageName);

        return (new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'pageName' => $pageName]
        ))->appends($request->query());
    }

    /**
     * Filter: abaikan barang keluar karena pemusnahan/retur.
     * (catatan NULL tetap dihitung sebagai barang keluar biasa)
     */
    private function bukanPemusnahanRetur($query, string $kolom = 'catatan'): void
    {
        $query->whereNull($kolom)->orWhereNotIn($kolom, self::KELUAR_NON_PENJUALAN);
    }

    /**
     * Status stok tiap barang (Habis / Kritis / Rendah / Aman).
     *
     * Memakai AdaptiveThresholdService::classifyStatus() — fungsi yang sama dengan
     * halaman Notifikasi Stok — supaya status satu barang selalu sama di semua modul.
     * Jika service itu belum ada (misal di project lokal versi lama), dipakai aturan
     * cadangan berbasis stok minimum.
     */
    private function hitungStatusStok($userId)
    {
        $items   = \App\Models\Item::where('user_id', '=', $userId)->get();
        $urutan  = ['habis' => 1, 'kritis' => 2, 'rendah' => 3, 'aman' => 4];
        $service = class_exists(\App\Services\AdaptiveThresholdService::class)
            ? app(\App\Services\AdaptiveThresholdService::class)
            : null;

        return $items->map(function ($item) use ($service, $urutan) {
            $kode = (string) $item->kode_barang;

            if ($service) {
                $stok      = $service->getCurrentStock($kode);
                $status    = $service->classifyStatus($kode);
                $threshold = DB::table('stock_thresholds')->where('item_id', $kode)->first();

                // Barang Habis: classifyStatus() langsung mengembalikan 'habis' tanpa sempat
                // menghitung batas, jadi barang yang belum punya baris threshold dihitung di sini
                // supaya Batas Rendah/Kritis tetap bisa ditampilkan sebagai patokan restok.
                if ($status === 'habis' && !$threshold) {
                    $service->calculateAndSaveThreshold($kode);
                    $threshold = DB::table('stock_thresholds')->where('item_id', $kode)->first();
                }

                // Stok minus = barang keluar tercatat lebih banyak dari barang masuk (data perlu dicek)
                $catatanMinus = $stok < 0
                    ? ' · data minus: keluar ' . $this->angka(abs($stok)) . ' lebih banyak dari masuk'
                    : '';

                if ($status === 'habis' && (!$threshold || (float) $threshold->adc === 0.0)) {
                    $keterangan = 'Stok ' . $this->angka($stok) . ' · stok sudah habis' . $catatanMinus;
                } elseif ($status === 'habis') {
                    $keterangan = 'Stok ' . $this->angka($stok)
                        . ' / Batas Rendah ' . $this->angka($threshold->low_threshold)
                        . ' / Kritis ' . $this->angka($threshold->critical_threshold)
                        . $catatanMinus;
                } elseif (!$threshold || (float) $threshold->adc === 0.0) {
                    // ADC = 0 -> barang belum pernah keluar, service memberi status minimal Rendah
                    // (lihat classifyStatus). Stok minimum tidak dipakai di sini.
                    $keterangan = 'Stok ' . $this->angka($stok)
                        . ' · belum pernah ada barang keluar, jadi batas belum bisa dihitung';
                } else {
                    $keterangan = 'Stok ' . $this->angka($stok)
                        . ' / Batas Rendah ' . $this->angka($threshold->low_threshold)
                        . ' / Kritis ' . $this->angka($threshold->critical_threshold);
                }
            } else {
                // Aturan cadangan (tanpa AdaptiveThresholdService)
                $stok   = (float) DB::table('barang_masuks')->where('kode_barang', $kode)->sum('jumlah')
                        - (float) DB::table('barang_keluars')->where('kode_barang', $kode)->sum('jumlah_keluar');
                $minStok = $item->stok_minimum ?? 5;
                $status  = $stok <= 0 ? 'habis' : ($stok <= $minStok ? 'kritis' : ($stok <= $minStok * 1.5 ? 'rendah' : 'aman'));
                $keterangan = 'Stok ' . $this->angka($stok) . ' / Minimum ' . $this->angka($minStok);
            }

            return [
                'kode_barang' => $item->kode_barang,
                'nama'        => $item->nama_barang,
                'tag'         => ucfirst($status),
                'stok'        => $stok,
                'keterangan'  => $keterangan,
                'urgensi'     => $urutan[$status] ?? 4,
            ];
        });
    }

    /**
     * Format angka Indonesia: 1.250 / 2,5 (desimal hanya bila perlu).
     */
    private function angka($nilai): string
    {
        $nilai = (float) $nilai;
        return floor($nilai) == $nilai
            ? number_format($nilai, 0, ',', '.')
            : number_format($nilai, 1, ',', '.');
    }

    public function exportPrioritasPdf(Request $request)
    {
        $dateFrom     = $request->input('date_from', date('Y-m-01'));
        $dateTo       = $request->input('date_to', date('Y-m-d'));
        $filterStatus = strtolower($request->input('filter_status', 'semua'));
        $userId       = \Illuminate\Support\Facades\Auth::id();

        // Status dihitung dengan aturan yang SAMA dengan dashboard & Notifikasi Stok
        $dataPrioritas = $this->hitungStatusStok($userId);

        // 5. Filter berdasarkan status yang dipilih
        // Hanya tampilkan barang yang perlu tindakan: Habis, Kritis, Rendah
        $dataPrioritas = $dataPrioritas->filter(fn ($item) => $item['tag'] !== 'Aman');

        if ($filterStatus !== 'semua') {
            $dataPrioritas = $dataPrioritas->filter(function ($item) use ($filterStatus) {
                return strtolower($item['tag']) === $filterStatus;
            });
        }

        $prioritasItems = $dataPrioritas->sortBy('urgensi')->values();

        // 6. Generate PDF (Sertakan $dateFrom dan $dateTo)
        $pdf = Pdf::loadView('dashboard.prioritas_pdf', [
            'items'        => $prioritasItems,
            'dateFrom'     => $dateFrom,
            'dateTo'       => $dateTo,
            'filterStatus' => ucfirst($filterStatus),
            'printedBy'    => Auth::check() ? Auth::user()->name : 'Gudang',
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('laporan_prioritas_tindakan_' . date('Ymd_His') . '.pdf');
    }

    public function exportIdleStockPdf (Request $request)
    {
        $idleItems = $this->getIdleStockData($request, true);
        // Periode yang dipakai analisis FSN (90 hari), bukan periode filter dashboard
        [$dateFrom, $dateTo] = $this->periodeFsn($request);

        $pdf = Pdf::loadView('dashboard.idle_stock_pdf', [
            'items'     => $idleItems,
            'periode'   => $dateFrom->translatedFormat('j F Y') . ' s/d ' . $dateTo->translatedFormat('j F Y'),
            'sortOrder' => $request->input('idle_sort', 'desc'),
            'filterFsn' => $this->filterFsn($request),
            'printedBy' => Auth::check() ? Auth::user()->name : 'Gudang',
        ])->setPaper('a4', 'landscape'); // landscape: tabel FSN punya 10 kolom

        return $pdf->stream('laporan_idle_stock_' . date('Ymd_His') . '.pdf');
    }
}