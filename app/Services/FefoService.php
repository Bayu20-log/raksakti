<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alokasi barang keluar ke batch barang masuk dengan metode FEFO
 * (First Expired, First Out).
 *
 * - Satu batch = satu baris barang_masuks (barang_masuks.id).
 * - Batch yang dipakai setiap barang keluar dicatat di tabel barang_keluar_batches.
 * - Barang keluar yang BELUM punya catatan alokasi (data lama, atau dibuat dari bagian
 *   lain aplikasi) tetap dikurangkan dengan perkiraan FEFO, sehingga jumlah sisa semua
 *   batch selalu sama dengan stok total (masuk - keluar).
 */
class FefoService
{
    /** Jenis barang keluar (kolom catatan) yang BOLEH mengambil batch yang sudah kadaluarsa */
    public const JENIS_PEMUSNAHAN = ['Penghapusan', 'Retur', 'Koreksi Pencatatan'];

    /** Form barang keluar memberi info "segera kadaluarsa" mulai sekian hari sebelum tanggal kadaluarsa */
    public const HARI_INFO_SEGERA_KADALUARSA = 30;

    private ?bool $tabelAda = null;

    public static function isPemusnahan(?string $catatan): bool
    {
        return in_array($catatan, self::JENIS_PEMUSNAHAN, true);
    }

    /** False bila migration barang_keluar_batches belum dijalankan */
    public function tabelTersedia(): bool
    {
        return $this->tabelAda ??= Schema::hasTable('barang_keluar_batches');
    }

    /**
     * Sisa stok tiap batch milik user (hanya batch dengan sisa > 0).
     * Bisa dibatasi ke satu grup kode + lokasi + kondisi.
     * Setiap baris mendapat properti tambahan: sisa (int).
     *
     * @param bool $kurangiBelumTeralokasi true  = barang keluar tanpa alokasi ikut dikurangkan (perkiraan FEFO)
     *                                     false = hanya alokasi yang tercatat (dipakai saat mengisi data lama)
     */
    public function sisaPerBatch(int $userId, ?string $kode = null, $idLokasi = null, $idKondisi = null, bool $kurangiBelumTeralokasi = true): Collection
    {
        $filterGrup = function ($q, string $tabel) use ($kode, $idLokasi, $idKondisi) {
            if ($kode !== null) {
                $q->where("$tabel.kode_barang", $kode)
                  ->where("$tabel.id_lokasi", $idLokasi)
                  ->where("$tabel.id_kondisi", $idKondisi);
            }
        };

        $batches = DB::table('barang_masuks')
            ->leftJoin('items', 'barang_masuks.kode_barang', '=', 'items.kode_barang')
            ->leftJoin('pemasoks', 'barang_masuks.id_pemasok', '=', 'pemasoks.id')
            ->leftJoin('lokasis', 'barang_masuks.id_lokasi', '=', 'lokasis.id')
            ->leftJoin('kondisis', 'barang_masuks.id_kondisi', '=', 'kondisis.id')
            ->where('barang_masuks.user_id', $userId)
            ->where(fn ($q) => $filterGrup($q, 'barang_masuks'))
            ->select(
                'barang_masuks.id',
                'barang_masuks.kode_barang',
                'barang_masuks.id_lokasi',
                'barang_masuks.id_kondisi',
                'barang_masuks.jumlah',
                'barang_masuks.tanggal_masuk',
                'barang_masuks.tanggal_kadaluarsa',
                'pemasoks.nama_pemasok',
                'lokasis.nama_lokasi',
                'kondisis.nama_kondisi',
                DB::raw('COALESCE(items.nama_barang, barang_masuks.kode_barang) as nama_barang')
            )
            ->get();

        // Jumlah yang sudah tercatat diambil dari tiap batch
        $teralokasi = collect();
        if ($this->tabelTersedia()) {
            $teralokasi = DB::table('barang_keluar_batches')
                ->whereIn('barang_masuk_id', DB::table('barang_masuks')
                    ->select('id')
                    ->where('user_id', $userId)
                    ->where(fn ($q) => $filterGrup($q, 'barang_masuks')))
                ->selectRaw('barang_masuk_id, SUM(jumlah) as total')
                ->groupBy('barang_masuk_id')
                ->pluck('total', 'barang_masuk_id');
        }

        // Total barang keluar per grup (untuk menghitung yang belum teralokasi)
        $keluarPerGrup = collect();
        if ($kurangiBelumTeralokasi) {
            $keluarPerGrup = DB::table('barang_keluars')
                ->where('user_id', $userId)
                ->where(fn ($q) => $filterGrup($q, 'barang_keluars'))
                ->selectRaw('kode_barang, id_lokasi, id_kondisi, SUM(jumlah_keluar) as total')
                ->groupBy('kode_barang', 'id_lokasi', 'id_kondisi')
                ->get()
                ->keyBy(fn ($r) => $this->kunci($r));
        }

        return $batches
            ->groupBy(fn ($b) => $this->kunci($b))
            ->flatMap(function (Collection $grup, $kunci) use ($teralokasi, $keluarPerGrup, $kurangiBelumTeralokasi) {
                // 1. Sisa menurut alokasi yang tercatat
                $totalTeralokasi = 0;
                foreach ($grup as $b) {
                    $pakai            = (int) ($teralokasi[$b->id] ?? 0);
                    $totalTeralokasi += $pakai;
                    $b->sisa          = max(0, (int) $b->jumlah - $pakai);
                }

                // 2. Barang keluar yang belum punya alokasi -> kurangi dari kadaluarsa terdekat
                if ($kurangiBelumTeralokasi) {
                    $belum = (int) ($keluarPerGrup[$kunci]->total ?? 0) - $totalTeralokasi;

                    foreach ($this->urutFefo($grup) as $b) {
                        if ($belum <= 0) {
                            break;
                        }
                        $ambil    = min($belum, $b->sisa);
                        $b->sisa -= $ambil;
                        $belum   -= $ambil;
                    }
                }

                return $grup;
            })
            ->filter(fn ($b) => $b->sisa > 0)
            ->values();
    }

    /**
     * Tentukan batch mana saja yang diambil untuk satu barang keluar (belum disimpan).
     *
     * Penjualan/pemakaian : hanya batch yang sudah masuk dan BELUM kadaluarsa pada $tanggal.
     * Penghapusan/Retur    : semua batch, yang kadaluarsa paling dulu otomatis terambil duluan.
     * $longgar = true      : bila batch yang layak tidak cukup, sisanya diambil dari batch mana pun
     *                        (hanya untuk mengisi data lama, supaya alokasinya tetap lengkap).
     *
     * @return array{alokasi: array<int,int>, kurang: int, stok_layak: int, stok_kadaluarsa: int, longgar: bool}
     *         alokasi = [barang_masuk_id => jumlah]
     */
    public function rencanakan(
        int $userId,
        string $kode,
        $idLokasi,
        $idKondisi,
        int $jumlah,
        string $tanggal,
        bool $pemusnahan,
        bool $longgar = false,
        bool $kurangiBelumTeralokasi = true
    ): array {
        $tanggal = substr($tanggal, 0, 10);
        $semua   = $this->urutFefo($this->sisaPerBatch($userId, $kode, $idLokasi, $idKondisi, $kurangiBelumTeralokasi));

        $sudahKadaluarsa = fn ($b) => !empty($b->tanggal_kadaluarsa) && substr($b->tanggal_kadaluarsa, 0, 10) < $tanggal;

        $layak = $semua->filter(function ($b) use ($tanggal, $pemusnahan, $sudahKadaluarsa) {
            if (substr((string) $b->tanggal_masuk, 0, 10) > $tanggal) {
                return false; // batch belum masuk pada tanggal tersebut
            }
            return $pemusnahan || !$sudahKadaluarsa($b);
        });

        $alokasi   = [];
        $kebutuhan = $jumlah;

        $ambilDari = function (Collection $daftar) use (&$alokasi, &$kebutuhan) {
            foreach ($daftar as $b) {
                if ($kebutuhan <= 0) {
                    return;
                }
                $sudah = $alokasi[$b->id] ?? 0;
                $ambil = min($kebutuhan, $b->sisa - $sudah);
                if ($ambil > 0) {
                    $alokasi[$b->id] = $sudah + $ambil;
                    $kebutuhan      -= $ambil;
                }
            }
        };

        $ambilDari($layak);

        $pakaiLonggar = false;
        if ($kebutuhan > 0 && $longgar) {
            $sebelum = $kebutuhan;
            $ambilDari($semua);
            $pakaiLonggar = $kebutuhan < $sebelum;
        }

        return [
            'alokasi'         => $alokasi,
            'kurang'          => $kebutuhan,
            'stok_layak'      => (int) $layak->sum('sisa'),
            'stok_kadaluarsa' => (int) $semua->filter($sudahKadaluarsa)->sum('sisa'),
            'longgar'         => $pakaiLonggar,
        ];
    }

    /**
     * Ringkasan stok satu grup kode + lokasi + kondisi pada $tanggal (untuk form barang keluar):
     * stok yang boleh dijual (belum kadaluarsa), stok yang sudah kadaluarsa, dan daftar batch
     * berurutan FEFO (yang akan diambil duluan ada di atas).
     *
     * @return array{stok_layak: int, stok_kadaluarsa: int, batches: array, stok_segera_kadaluarsa: int,
     *               tanggal_segera_kadaluarsa: ?string, jumlah_segera_terdekat: int, hari_menuju_kadaluarsa: ?int}
     */
    public function ringkasanStok(int $userId, string $kode, $idLokasi, $idKondisi, string $tanggal): array
    {
        $tanggal = substr($tanggal, 0, 10);

        $daftar = $this->urutFefo($this->sisaPerBatch($userId, $kode, $idLokasi, $idKondisi))
            ->map(function ($b) use ($tanggal) {
                $kadaluarsa = $b->tanggal_kadaluarsa ? substr($b->tanggal_kadaluarsa, 0, 10) : null;
                $sudah      = $kadaluarsa !== null && $kadaluarsa < $tanggal;

                return [
                    'id'                 => $b->id,
                    'nama_pemasok'       => $b->nama_pemasok,
                    'tanggal_masuk'      => substr((string) $b->tanggal_masuk, 0, 10),
                    'tanggal_kadaluarsa' => $kadaluarsa,
                    'sisa'               => (int) $b->sisa,
                    'sudah_kadaluarsa'   => $sudah,
                    // Selisih hari dari tanggal acuan ke tanggal kadaluarsa (minus = sudah lewat), untuk pewarnaan di form
                    'hari_ke_kadaluarsa' => $kadaluarsa !== null
                        ? (int) round(\Carbon\Carbon::parse($tanggal)->diffInDays(\Carbon\Carbon::parse($kadaluarsa), false))
                        : null,
                    'layak'              => !$sudah && substr((string) $b->tanggal_masuk, 0, 10) <= $tanggal,
                ];
            })
            ->values();

        // Info "segera kadaluarsa": batch yang kadaluarsa hari ini s/d HARI_INFO_SEGERA_KADALUARSA hari lagi
        $batasInfo = \Carbon\Carbon::parse($tanggal)->addDays(self::HARI_INFO_SEGERA_KADALUARSA)->toDateString();
        $segera    = $daftar->filter(fn ($b) => $b['tanggal_kadaluarsa'] !== null
            && $b['tanggal_kadaluarsa'] >= $tanggal && $b['tanggal_kadaluarsa'] <= $batasInfo);
        $terdekat  = $segera->min('tanggal_kadaluarsa');

        return [
            'stok_layak'                => (int) $daftar->where('layak', true)->sum('sisa'),
            'stok_kadaluarsa'           => (int) $daftar->where('sudah_kadaluarsa', true)->sum('sisa'),
            'batches'                   => $daftar->all(),
            'stok_segera_kadaluarsa'    => (int) $segera->sum('sisa'),
            'tanggal_segera_kadaluarsa' => $terdekat,
            'jumlah_segera_terdekat'    => $terdekat ? (int) $segera->where('tanggal_kadaluarsa', $terdekat)->sum('sisa') : 0,
            'hari_menuju_kadaluarsa'    => $terdekat
                ? (int) \Carbon\Carbon::parse($tanggal)->diffInDays(\Carbon\Carbon::parse($terdekat))
                : null,
        ];
    }

    /** Simpan hasil rencanakan() untuk barang keluar yang sudah dibuat */
    public function simpan(int $barangKeluarId, array $alokasi): void
    {
        if (empty($alokasi)) {
            return;
        }

        $sekarang = now();
        $rows     = [];
        foreach ($alokasi as $barangMasukId => $jumlah) {
            $rows[] = [
                'barang_keluar_id' => $barangKeluarId,
                'barang_masuk_id'  => $barangMasukId,
                'jumlah'           => $jumlah,
                'created_at'       => $sekarang,
                'updated_at'       => $sekarang,
            ];
        }

        DB::table('barang_keluar_batches')->insert($rows);
    }

    /** Urutan FEFO: kadaluarsa terdekat dulu, tanpa tanggal kadaluarsa paling akhir, lalu id */
    private function urutFefo(Collection $batches): Collection
    {
        return $batches
            ->sortBy(fn ($b) => ($b->tanggal_kadaluarsa ?: '9999-12-31') . '|' . str_pad($b->id, 12, '0', STR_PAD_LEFT))
            ->values();
    }

    private function kunci($row): string
    {
        return $row->kode_barang . '|' . $row->id_lokasi . '|' . $row->id_kondisi;
    }
}
