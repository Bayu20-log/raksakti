<?php

namespace App\Http\Controllers;

use App\Models\Pemasok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class PemasokController extends Controller
{
    public function index(Request $request)
    {
        $query = Pemasok::query()
            ->where('user_id', Auth::id());

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_pemasok', 'like', "%{$search}%")
                  ->orWhere('alamat', 'like', "%{$search}%")
                  ->orWhere('no_telepon', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('jenis', 'like', "%{$search}%")
                  ->orWhere('nama_pic', 'like', "%{$search}%")
                  ->orWhere('bergabung_sejak', 'like', "%{$search}%");
            });
        }

        $pemasoks = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();
        return view('pemasok.index', compact('pemasoks'));
    }

    public function create()
    {
        return view('pemasok.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_pemasok'    => 'required|string|max:255|unique:pemasoks,nama_pemasok',
            'email'           => 'required|string|email|max:255',
            'nama_pic'        => 'required|string|max:255',
            'no_telepon'      => 'nullable|digits_between:8,15',
            'alamat'          => 'nullable|string',
            'jenis'           => 'nullable|string|max:50',
            'bergabung_sejak' => 'nullable|date',
        ], $this->pesanValidasi());

        Pemasok::create([
            'nama_pemasok'   => $request->nama_pemasok,
            'email'          => $request->email,
            'no_telepon'     => $request->no_telepon,
            'alamat'         => $request->alamat,
            'jenis'          => $request->jenis,
            'bergabung_sejak'=> $request->bergabung_sejak,
            'nama_pic'       => $request->nama_pic,
            'user_id'        => Auth::id(),
        ]);

        return redirect()->route('pemasok.index')->with('success', 'Pemasok berhasil ditambahkan');
    }

    // ==========================================
    // FUNGSI AJAX: DISAMAKAN DENGAN MASTER DATA
    // ==========================================
    public function storeAjax(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_pemasok' => 'required|string|max:255|unique:pemasoks,nama_pemasok',
            'nama_pic'     => 'required|string|max:255',
            'email'        => 'required|email|max:255',
        ], [
            'nama_pemasok.required' => 'Nama pemasok wajib diisi.',
            'nama_pemasok.unique'   => 'Pemasok ini sudah terdaftar.',
            'nama_pic.required'     => 'Nama PIC wajib diisi.',
            'email.required'        => 'Email wajib diisi.',
            'email.email'           => 'Format email tidak valid.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ], 400);
        }

        try {
            $pemasok = Pemasok::create([
                'nama_pemasok' => $request->nama_pemasok,
                'nama_pic'     => $request->nama_pic,
                'email'        => $request->email,
                'user_id'      => Auth::id(),
            ]);

            return response()->json([
                'success' => true,
                'data'    => $pemasok
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem di server.'
            ], 500);
        }
    }

    /**
     * Pesan validasi Bahasa Indonesia (LK-12).
     * Pesan nomor telepon tetap memakai versi yang sudah ada.
     */
    private function pesanValidasi(): array
    {
        return [
            'nama_pemasok.required'     => 'Nama pemasok wajib diisi.',
            'nama_pemasok.unique'       => 'Nama pemasok ini sudah terdaftar.',
            'nama_pemasok.max'          => 'Nama pemasok maksimal 255 karakter.',
            'email.required'            => 'Email wajib diisi.',
            'email.email'               => 'Format email tidak valid.',
            'nama_pic.required'         => 'Nama PIC wajib diisi.',
            'nama_pic.max'              => 'Nama PIC maksimal 255 karakter.',
            'no_telepon.digits_between' => 'Nomor telepon hanya boleh berisi angka (tanpa spasi, tanda + atau -) dengan panjang 8–15 digit.',
            'jenis.max'                 => 'Jenis pemasok maksimal 50 karakter.',
            'bergabung_sejak.date'      => 'Tanggal bergabung tidak valid.',
        ];
    }

    public function edit(Pemasok $pemasok)
    {
        $this->pastikanMilikUser($pemasok);

        return view('pemasok.edit', compact('pemasok'));
    }

    public function update(Request $request, Pemasok $pemasok)
    {
        $this->pastikanMilikUser($pemasok);

        $request->validate([
            'nama_pemasok'    => 'required|string|max:255|unique:pemasoks,nama_pemasok,' . $pemasok->id,
            'email'           => 'required|string|email|max:255',
            'nama_pic'        => 'required|string|max:255',
            'no_telepon'      => 'nullable|digits_between:8,15',
            'alamat'          => 'nullable|string',
            'jenis'           => 'nullable|string|max:50',
            'bergabung_sejak' => 'nullable|date',
        ], $this->pesanValidasi());

        $pemasok->update($request->only([
            'nama_pemasok',
            'email',
            'no_telepon',
            'alamat',
            'jenis',
            'bergabung_sejak',
            'nama_pic',
        ]));

        return redirect()->route('pemasok.index')->with('success', 'Pemasok berhasil diperbarui');
    }

    public function destroy(Pemasok $pemasok)
    {
        $this->pastikanMilikUser($pemasok);

        try {
            // Pemasok dipakai di barang masuk (barang_masuks.id_pemasok) -> tolak (MD-07)
            $jumlahTransaksi = $pemasok->barangMasuks()->count();

            if ($jumlahTransaksi > 0) {
                return back()->with('error', 'Pemasok "' . $pemasok->nama_pemasok . '" tidak dapat dihapus karena sudah dipakai di '
                    . number_format($jumlahTransaksi, 0, ',', '.') . ' transaksi barang masuk.');
            }

            $pemasok->delete();
            return redirect()->route('pemasok.index')->with('success', 'Pemasok berhasil dihapus.');
        } catch (QueryException $e) {
            $mysqlCode   = $e->errorInfo[1] ?? null;
            $sqlState    = $e->errorInfo[0] ?? null;
            $pgSqlCode   = $e->getCode();

            if ($sqlState === '23000' || $mysqlCode == 1451 || $pgSqlCode == '23503') {
                return back()->with('error', 'Tidak dapat menghapus data karena sudah digunakan untuk pencatatan barang masuk/keluar.');
            }

            report($e);
            return back()->with('error', 'Terjadi kesalahan saat menghapus data.');
        }
    }

    // =====================================================================
    // DETAIL PASOKAN & EXPORT PDF (halaman "Detail Pemasok" dari dashboard)
    // Hanya dipakai jika route pemasok.detail-pasokan / pemasok.export-pdf
    // mengarah ke controller ini (cek routes/web.php).
    // =====================================================================

    public function detailPasokan(Request $request)
    {
        $userId = Auth::id();

        // Validasi filter tanggal (sama seperti dashboard, DB-03)
        if ($request->filled('date_from') || $request->filled('date_to')) {
            $from  = $this->parseTanggal($request->input('date_from'));
            $to    = $this->parseTanggal($request->input('date_to'));
            $query = $request->except(['date_from', 'date_to', 'page']);

            if (!$from || !$to) {
                return redirect()->route('pemasok.detail-pasokan', $query)
                    ->with('info_tanggal', 'Tanggal filter tidak lengkap atau tidak valid, sehingga laporan menampilkan 30 hari terakhir.');
            }

            if ($from->gt($to)) {
                return redirect()->route('pemasok.detail-pasokan', $query + [
                        'date_from' => $to->format('Y-m-d'),
                        'date_to'   => $from->format('Y-m-d'),
                    ])
                    ->with('info_tanggal', 'Tanggal awal (' . $from->locale('id')->translatedFormat('j F Y') . ') lebih besar dari tanggal akhir ('
                        . $to->locale('id')->translatedFormat('j F Y') . '), sehingga tanggal ditukar otomatis.');
            }
        }

        [$dateFrom, $dateTo] = $this->resolvePeriode($request);
        $formattedDateFrom   = $dateFrom->format('Y-m-d');
        $formattedDateTo     = $dateTo->format('Y-m-d');
        $selectedPemasokId   = $request->input('pemasok_id');

        $listPemasok = DB::table('pemasoks')
            ->where('user_id', '=', $userId)
            ->select('id', 'nama_pemasok')
            ->orderBy('nama_pemasok', 'asc')
            ->get();

        $pemasoks = $this->queryPasokan($request, $userId, $dateFrom, $dateTo)
            ->paginate(10)
            ->withQueryString();

        // [Tambahan Pemasok] dasar kolom Kontribusi (%) + jumlah pemasok tanpa pasokan
        $totalNominalPeriode = $this->totalNominalPeriode($userId, $dateFrom, $dateTo);
        $jumlahTanpaPasokan  = $this->jumlahPemasokTanpaPasokan($userId, $dateFrom, $dateTo);

        // Pakai titik, bukan "\" — garis miring terbalik gagal di server Linux (cPanel)
        return view('pemasok.detail_pasokan', compact(
            'pemasoks',
            'listPemasok',
            'selectedPemasokId',
            'formattedDateFrom',
            'formattedDateTo',
            'dateFrom',
            'dateTo',
            'totalNominalPeriode', // [Tambahan Pemasok]
            'jumlahTanpaPasokan'   // [Tambahan Pemasok]
        ));
    }

    public function exportPdf(Request $request)
    {
        $userId = Auth::id();

        [$dateFrom, $dateTo] = $this->resolvePeriode($request);

        // Isi PDF sama persis dengan tabel di halaman
        $pemasoks = $this->queryPasokan($request, $userId, $dateFrom, $dateTo)->get();

        $pdf = Pdf::loadView('pemasok.pemasok_pdf', [
            'pemasoks'  => $pemasoks,
            'dateFrom'  => $dateFrom->format('Y-m-d'),
            'dateTo'    => $dateTo->format('Y-m-d'),
            'periode'   => $dateFrom->locale('id')->translatedFormat('j F Y') . ' s/d ' . $dateTo->locale('id')->translatedFormat('j F Y'),
            'printedBy' => Auth::check() ? Auth::user()->name : 'Gudang',
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('laporan_pasokan_pemasok_' . date('Ymd_His') . '.pdf');
    }

    /**
     * Query rekap pasokan per pemasok (dipakai halaman detail & PDF).
     */
    private function queryPasokan(Request $request, $userId, Carbon $dateFrom, Carbon $dateTo)
    {
        $query = DB::table('pemasoks')
            ->where('pemasoks.user_id', '=', $userId) // hanya pemasok milik user login
            ->leftJoin('barang_masuks', function ($join) use ($userId, $dateFrom, $dateTo) {
                $join->on('pemasoks.id', '=', 'barang_masuks.id_pemasok')
                    ->where('barang_masuks.user_id', '=', $userId)
                    // [Tambahan Pemasok] baris asli dinonaktifkan: toDateString() membuat batas akhir jadi
                    // "tanggal 00:00:00", sehingga barang masuk pada tanggal akhir (misal hari ini) tidak
                    // terhitung, padahal di donut Top Pemasok dashboard terhitung.
                    // ->whereBetween('barang_masuks.tanggal_masuk', [$dateFrom->toDateString(), $dateTo->toDateString()]);
                    ->whereBetween('barang_masuks.tanggal_masuk', [$dateFrom, $dateTo]); // 00:00:00 s/d 23:59:59, sama dengan dashboard
            });

        if ($request->filled('pemasok_id')) {
            $query->where('pemasoks.id', '=', $request->input('pemasok_id'));
        }

        // Kotak pencarian: nama pemasok, PIC, atau email
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('pemasoks.nama_pemasok', 'like', "%{$search}%")
                  ->orWhere('pemasoks.nama_pic', 'like', "%{$search}%")
                  ->orWhere('pemasoks.email', 'like', "%{$search}%");
            });
        }

        $query->select(
                'pemasoks.id',
                'pemasoks.nama_pemasok',
                'pemasoks.nama_pic',
                'pemasoks.no_telepon',
                'pemasoks.email',
                // alias untuk view PDF
                'pemasoks.nama_pic as pic',
                'pemasoks.no_telepon as no_hp',
                DB::raw('COUNT(barang_masuks.id) as total_transaksi'),
                DB::raw('COUNT(barang_masuks.id) as frekuensi'),
                DB::raw('COALESCE(SUM(barang_masuks.jumlah), 0) as total_barang_masuk'),
                DB::raw('COALESCE(SUM(barang_masuks.total_harga), 0) as total_nominal')
            )
            ->groupBy('pemasoks.id', 'pemasoks.nama_pemasok', 'pemasoks.nama_pic', 'pemasoks.no_telepon', 'pemasoks.email');

        // Centang "Tampilkan semua pemasok (termasuk 0 transaksi)"
        if (!$request->boolean('show_all')) {
            $query->havingRaw('COUNT(barang_masuks.id) > 0');
        }

        // [Tambahan Pemasok] urutan asli dinonaktifkan; diurutkan berdasarkan nilai pasokan (Rp)
        // supaya sama dengan donut Top Pemasok di dashboard.
        // return $query->orderByDesc('total_barang_masuk')->orderBy('pemasoks.nama_pemasok');
        return $query->orderByDesc('total_nominal')->orderByDesc('total_barang_masuk')->orderBy('pemasoks.nama_pemasok');
    }

    /**
     * [Tambahan Pemasok] Total nilai pasokan (Rp) SEMUA pemasok pada periode, dasar kolom Kontribusi (%).
     * Dasarnya sama dengan donut Top Pemasok di dashboard, jadi persentasenya bisa dicocokkan.
     */
    private function totalNominalPeriode($userId, Carbon $dateFrom, Carbon $dateTo): float
    {
        return (float) DB::table('barang_masuks')
            ->join('pemasoks', 'pemasoks.id', '=', 'barang_masuks.id_pemasok')
            ->where('barang_masuks.user_id', '=', $userId)
            ->whereBetween('barang_masuks.tanggal_masuk', [$dateFrom, $dateTo])
            ->sum('barang_masuks.total_harga');
    }

    /**
     * [Tambahan Pemasok] Jumlah pemasok milik user yang TIDAK punya pasokan pada periode
     * (untuk info "X pemasok tidak ada pasokan" di bawah tabel).
     */
    private function jumlahPemasokTanpaPasokan($userId, Carbon $dateFrom, Carbon $dateTo): int
    {
        return DB::table('pemasoks')
            ->where('pemasoks.user_id', '=', $userId)
            ->whereNotExists(function ($q) use ($userId, $dateFrom, $dateTo) {
                $q->select(DB::raw(1))
                  ->from('barang_masuks')
                  ->whereColumn('barang_masuks.id_pemasok', 'pemasoks.id')
                  ->where('barang_masuks.user_id', '=', $userId)
                  ->whereBetween('barang_masuks.tanggal_masuk', [$dateFrom, $dateTo]);
            })
            ->count();
    }

    /**
     * Periode laporan. Default: 30 hari terakhir (sama dengan dashboard).
     */
    private function resolvePeriode(Request $request): array
    {
        $from = $this->parseTanggal($request->input('date_from'));
        $to   = $this->parseTanggal($request->input('date_to'));

        if ($from && $to) {
            if ($from->gt($to)) {
                [$from, $to] = [$to, $from];
            }
            return [$from->startOfDay(), $to->endOfDay()];
        }

        return [Carbon::today()->subDays(29)->startOfDay(), Carbon::today()->endOfDay()];
    }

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
     * Cegah user mengubah/menghapus pemasok milik user lain lewat URL.
     */
    private function pastikanMilikUser(Pemasok $pemasok): void
    {
        abort_unless((int) $pemasok->user_id === (int) Auth::id(), 403, 'Anda tidak memiliki akses ke data pemasok ini.');
    }
}
