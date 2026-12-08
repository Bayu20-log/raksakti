<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BarangMasuk;
use App\Models\Item;
use App\Models\Pemasok;
use App\Models\Lokasi;
use App\Models\Kondisi;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;

class BarangMasukController extends Controller
{
    public function index(Request $request)
    {
        $user    = Auth::user();
        $search  = $request->input('search');
        $lokasiId = $request->input('lokasi');

        $barangMasuks = BarangMasuk::with(['item', 'pemasok', 'lokasi', 'kondisi', 'user'])
            ->where('user_id', $user->id)
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('item', fn($qi) => $qi->where('nama_barang', 'like', "%{$search}%"))
                      ->orWhereHas('lokasi', fn($ql) => $ql->where('nama_lokasi', 'like', "%{$search}%"))
                      ->orWhereHas('kondisi', fn($qk) => $qk->where('nama_kondisi', 'like', "%{$search}%"))
                      ->orWhereHas('pemasok', fn($qp) => $qp->where('nama_pemasok', 'like', "%{$search}%"));
                });
            })
            ->when($lokasiId, fn($q) => $q->where('id_lokasi', $lokasiId))
            ->latest()
            ->paginate(10);

        $lokasiIds = BarangMasuk::where('user_id', auth()->id())
            ->distinct()
            ->pluck('id_lokasi');

        $lokasis = Lokasi::whereIn('id', $lokasiIds)
            ->orderBy('nama_lokasi')
            ->get();

        return view('barangmasuk.index', compact('barangMasuks', 'lokasis'));
    }

    public function create()
    {
        // BM2: stok saat ini per produk (masuk - keluar), ditampilkan setelah produk dipilih.
        $masuk  = \Illuminate\Support\Facades\DB::table('barang_masuks')->where('user_id', Auth::id())
            ->selectRaw('kode_barang, SUM(jumlah) as total')->groupBy('kode_barang')->pluck('total', 'kode_barang');
        $keluar = \Illuminate\Support\Facades\DB::table('barang_keluars')->where('user_id', Auth::id())
            ->selectRaw('kode_barang, SUM(jumlah_keluar) as total')->groupBy('kode_barang')->pluck('total', 'kode_barang');
        $stokPerItem = [];
        foreach ($masuk as $kode => $total) {
            $stokPerItem[$kode] = (int) $total - (int) ($keluar[$kode] ?? 0);
        }
        foreach ($keluar as $kode => $total) {
            $stokPerItem[$kode] ??= -(int) $total;
        }

        return view('barangmasuk.create', [
            'stokPerItem' => $stokPerItem,
            'items' => Item::with('satuan')->where('user_id', Auth::id())->get(),
            'pemasoks' => Pemasok::where('user_id', Auth::id())->get(),
            'lokasis' => Lokasi::where('user_id', Auth::id())->get(),
            'kondisis' => Kondisi::where('user_id', Auth::id())->get(),
            'users' => User::all(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_barang' => 'required|string|max:255',
            'jumlah' => 'required|integer|min:1',
            'harga_satuan' => ['required', 'numeric', 'min:1', 'not_regex:/^0/'],
            'total_harga' => 'nullable|numeric',
            'tanggal_masuk' => 'required|date',
            'tanggal_kadaluarsa' => ['required', 'date', $this->aturanKadaluarsa($request)],
            'id_pemasok' => 'required|exists:pemasoks,id',
            'id_lokasi' => 'required|exists:lokasis,id',
            'id_kondisi' => 'required|exists:kondisis,id',
            'catatan' => 'nullable|string|max:1000',
        ], $this->pesanValidasi());

        try {
            $total = $validated['jumlah'] * $validated['harga_satuan'];

            $barang = BarangMasuk::create([
                'kode_barang' => $validated['kode_barang'],
                'jumlah' => $validated['jumlah'],
                'harga_satuan' => $validated['harga_satuan'],
                'total_harga' => $total,
                'tanggal_masuk' => $validated['tanggal_masuk'],
                'tanggal_kadaluarsa' => $validated['tanggal_kadaluarsa'],
                'id_pemasok' => $validated['id_pemasok'],
                'id_lokasi' => $validated['id_lokasi'],
                'id_kondisi' => $validated['id_kondisi'],
                'catatan' => $validated['catatan'],
                'user_id' => Auth::id(),
            ]);

            $data = BarangMasuk::with(['item', 'pemasok', 'lokasi', 'kondisi', 'user'])->find($barang->id);
            $qrData = "Kode Barang: {$data->kode_barang}\n"
                    . "Nama Barang: {$data->item->nama_barang}\n"
                    . "Kondisi: {$data->kondisi->nama_kondisi}";

            // PERBAIKAN IMAGICK: Gunakan format SVG
            $qrPath = 'qrcodes/' . $barang->kode_barang . '.svg';
            $qrCode = QrCode::format('svg')->size(300)->margin(2)->generate($qrData);
            
            Storage::disk('public_direct')->put($qrPath, $qrCode);
            $barang->update(['qr_code' => $qrPath]);

            $pesanSukses = 'Barang masuk berhasil ditambahkan beserta QR Code.';

            // Evaluasi ulang status stok barang ini supaya notifikasi langsung muncul (tanpa email).
            try {
                $hasil = app(\App\Services\AdaptiveThresholdService::class)->evaluateWithoutEmail((string) $validated['kode_barang'], 'transaksi');

                // Kalau status stok berubah karena barang masuk ini, beri tahu user langsung
                // di pesan sukses (mis. "Status stok Beans berubah: Habis → Aman.").
                if (!empty($hasil['changed']) && !empty($hasil['previous_status'])) {
                    $pesanSukses .= ' Status stok ' . ($data->item->nama_barang ?? $validated['kode_barang'])
                        . ' berubah: ' . ucfirst($hasil['previous_status'])
                        . ' → ' . ucfirst($hasil['status']) . '.';
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Evaluasi otomatis gagal: ' . $e->getMessage());
            }

            // Cek ulang notifikasi kadaluarsa (batch baru / batch yang habis terpakai).
            try {
                app(\App\Services\ExpiryMonitoringService::class)->cekKadaluarsa((int) auth()->id());
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Cek kadaluarsa gagal: ' . $e->getMessage());
            }

            return redirect()->route('barang-masuk.index')->with('success', $pesanSukses);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menyimpan data: ' . $e->getMessage());
        }
    }

    /**
     * BM-10: tanggal kadaluarsa hanya berupa tanggal (kolom database bertipe date, jam tidak
     * tersimpan), jadi dibandingkan per tanggal: tidak boleh sebelum tanggal masuk.
     */
    private function aturanKadaluarsa(Request $request): \Closure
    {
        return function (string $atribut, $nilai, \Closure $gagal) use ($request) {
            $masuk = substr((string) $request->tanggal_masuk, 0, 10);
            $kadaluarsa = substr((string) $nilai, 0, 10);

            if ($masuk !== '' && $kadaluarsa !== '' && $kadaluarsa < $masuk) {
                $gagal('Tanggal kadaluarsa tidak boleh sebelum tanggal masuk.');
            }
        };
    }

    /** Pesan validasi (Bahasa Indonesia) untuk form barang masuk. */
    private function pesanValidasi(): array
    {
        return [
            'kode_barang.required'   => 'Produk wajib dipilih.',
            'kode_barang.exists'     => 'Produk yang dipilih tidak valid.',
            'jumlah.required'        => 'Jumlah wajib diisi.',
            'jumlah.integer'         => 'Jumlah harus berupa bilangan bulat.',
            'jumlah.min'             => 'Jumlah tidak boleh kurang dari 1.',
            'harga_satuan.required'  => 'Harga beli wajib diisi.',
            'harga_satuan.numeric'   => 'Harga beli harus berupa angka.',
            'harga_satuan.min'       => 'Harga beli minimal adalah 1.',
            'harga_satuan.not_regex' => 'Harga beli tidak boleh 0 atau diawali dengan angka 0.',
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi.',
            'tanggal_masuk.date'     => 'Tanggal masuk tidak valid.',
            'tanggal_kadaluarsa.required' => 'Tanggal kadaluarsa wajib diisi.',
            'tanggal_kadaluarsa.date'     => 'Tanggal kadaluarsa tidak valid.',
            'id_pemasok.required'    => 'Pemasok wajib dipilih.',
            'id_pemasok.exists'      => 'Pemasok yang dipilih tidak valid.',
            'id_lokasi.required'     => 'Lokasi wajib dipilih.',
            'id_lokasi.exists'       => 'Lokasi yang dipilih tidak valid.',
            'id_kondisi.required'    => 'Kondisi wajib dipilih.',
            'id_kondisi.exists'      => 'Kondisi yang dipilih tidak valid.',
            'catatan.max'            => 'Catatan maksimal 1.000 karakter.',
        ];
    }

    public function edit($id)
    {
        return view('barangmasuk.edit', [
            'barangmasuk' => BarangMasuk::findOrFail($id),
            'items' => Item::with('satuan')->where('user_id', Auth::id())->get(),
            'pemasoks' => Pemasok::where('user_id', Auth::id())->get(),
            'lokasis' => Lokasi::where('user_id', Auth::id())->get(),
            'kondisis' => Kondisi::where('user_id', Auth::id())->get(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'kode_barang' => 'required|exists:items,kode_barang',
            'jumlah' => 'required|integer|min:1',
            'harga_satuan' => ['required', 'numeric', 'min:1', 'not_regex:/^0/'],
            'tanggal_masuk' => 'required|date',
            'tanggal_kadaluarsa' => ['required', 'date', $this->aturanKadaluarsa($request)],
            'id_pemasok' => 'required|exists:pemasoks,id',
            'id_lokasi' => 'required|exists:lokasis,id',
            'id_kondisi' => 'required|exists:kondisis,id',
            'catatan' => 'nullable|string',
        ], $this->pesanValidasi());

        $barang = BarangMasuk::findOrFail($id);

        $barang->update([
            'kode_barang' => $request->kode_barang,
            'jumlah' => $request->jumlah,
            'harga_satuan' => $request->harga_satuan,
            'total_harga' => $request->jumlah * $request->harga_satuan,
            'tanggal_masuk' => $request->tanggal_masuk,
            'tanggal_kadaluarsa' => $request->tanggal_kadaluarsa,
            'id_pemasok' => $request->id_pemasok,
            'id_lokasi' => $request->id_lokasi,
            'id_kondisi' => $request->id_kondisi,
            'catatan' => $request->catatan,
        ]);

        return redirect()->route('barang-masuk.index')->with('success', 'Data barang masuk berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $barangMasuk = BarangMasuk::findOrFail($id);
        
        if ($barangMasuk->qr_code && Storage::disk('public_direct')->exists($barangMasuk->qr_code)) {
            Storage::disk('public_direct')->delete($barangMasuk->qr_code);
        }

        $barangMasuk->delete();
        return redirect()->route('barang-masuk.index')->with('success', 'Data barang masuk berhasil dihapus.');
    }

    public function show($id)
    {
        $barangMasuk = BarangMasuk::with(['item', 'pemasok', 'lokasi', 'kondisi', 'user'])->findOrFail($id);
        return view('barangmasuk.show', compact('barangMasuk'));
    }

    public function qrCard($id)
    {
        $barangMasuk = BarangMasuk::with(['item', 'pemasok', 'lokasi', 'kondisi', 'user'])->findOrFail($id);
        return view('barangmasuk.qr_card', compact('barangMasuk'));
    }

    public function cetakPDF($id)
    {
        $barangMasuk = BarangMasuk::with(['item', 'kondisi', 'user'])->findOrFail($id);
        
        $qrBase64 = null;
        if ($barangMasuk->qr_code && Storage::disk('public_direct')->exists($barangMasuk->qr_code)) {
            $qrContent = Storage::disk('public_direct')->get($barangMasuk->qr_code);
            // Sesuaikan base64 header untuk SVG
            $qrBase64 = 'data:image/svg+xml;base64,' . base64_encode($qrContent);
        }

        $pdf = Pdf::loadView('barangmasuk.qr_card_pdf', compact('barangMasuk', 'qrBase64'))
                ->setPaper('A4', 'portrait');

        return $pdf->download('detail_barang_masuk_' . $barangMasuk->kode_barang . '.pdf');
    }

    public function cetakBeritaAcara($id)
    {
        $barangMasuk = BarangMasuk::with(['item', 'lokasi', 'kondisi', 'user'])->findOrFail($id);
        
        $pdf = PDF::loadView('barangmasuk.berita_acara_pdf', [
            'barangMasuk' => $barangMasuk,
            'tanggal_lengkap' => now()->translatedFormat('d F Y'),
            'hari' => now()->translatedFormat('l'),
            'bulan' => now()->format('m'),
            'tahun' => now()->format('Y'),
            'nomor' => str_pad($barangMasuk->id, 3, '0', STR_PAD_LEFT),
            'lokasi' => $barangMasuk->lokasi->nama_lokasi ?? '-',
        ])->setPaper('A4', 'portrait');

        return $pdf->stream('berita_acara_barang_masuk.pdf');
    }

    public function cetakQRKecil($id)
    {
        $barangMasuk = BarangMasuk::with(['item'])->findOrFail($id);
        
        $qrBase64 = null;
        if ($barangMasuk->qr_code && Storage::disk('public_direct')->exists($barangMasuk->qr_code)) {
            $qrContent = Storage::disk('public_direct')->get($barangMasuk->qr_code);
            // Sesuaikan base64 header untuk SVG
            $qrBase64 = 'data:image/svg+xml;base64,' . base64_encode($qrContent);
        }

        $pdf = Pdf::loadView('barangmasuk.qr_only_pdf', compact('barangMasuk', 'qrBase64'))
                ->setPaper('A7', 'portrait'); 

        return $pdf->download('qr_kecil_' . $barangMasuk->kode_barang . '.pdf');
    }
}