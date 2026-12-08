<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Pemisah akses antar role: superadmin, gudang, dan viewer.
 *
 * ATURAN: DEFAULT TOLAK. Halaman di area login hanya bisa dibuka kalau nama rutenya
 * terdaftar untuk role user tersebut, atau termasuk rute umum. Rute baru yang belum
 * didaftarkan di sini otomatis tertutup untuk semua role, jadi tidak ada yang "lupa dikunci".
 *
 * Menambah fitur baru:
 *   - fitur gudang      -> tambahkan nama rutenya ke daftar 'gudang'
 *   - fitur superadmin  -> tambahkan ke 'superadmin'
 *   - fitur viewer      -> tambahkan ke 'viewer'
 *   - fitur untuk semua -> tambahkan ke COMMON
 * Pola boleh memakai * (contoh: 'item.*' = semua rute yang namanya diawali "item.").
 */
class EnsureRoleAccess
{
    /** Boleh dibuka oleh semua role yang sudah login. */
    private const COMMON = [
        'home',          // otomatis diarahkan ke halaman milik role masing-masing
        'dashboard',
        'profile.show',
        'profile.update',
        'logout',
        'password.*',
        'verification.*',
    ];

    /** Rute umum yang kebetulan tidak punya nama (bawaan Breeze), dicocokkan lewat URI. */
    private const COMMON_URI = [
        'confirm-password',
    ];

    /** Rute yang hanya boleh dibuka oleh role tertentu. */
    private const BY_ROLE = [
        'superadmin' => [
            'dashboard.superadmin',
            'user.*',                 // kelola user
            'laporan.stok.admin',
        ],

        'gudang' => [
            'dashboard.gudang',
            'notifications.*',
            'stock-notifications.*',
            'notifikasi-kadaluarsa.*',
            'prioritas-tindakan.*',
            'idle-stock.*',
            'pemasok.*',
            'barang-masuk.*',
            'barang-keluar.*',
            'kategori.*',
            'satuan.*',
            'lokasi.*',
            'kondisi.*',
            'item.*',
            'aset.*',
            'omzet.*',
            'laporan',                // stok & arus barang (dikunci satu per satu
            'laporan.arus',           // supaya laporan.stok.viewer / laporan.stok.admin
            'laporan.arus.*',         // tidak ikut terbuka untuk gudang)
            'laporan.pdf',
            'laporan.excel',
            'laporan.aset',
            'export.*',
            'prediksi.*',
            'purchase-order.*',       // purchase order dari hasil prediksi
        ],

        'viewer' => [
            'dashboard.viewer',
            'laporan.stok.viewer',
        ],
    ];

    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();

        // Hanya area login yang diperiksa. Halaman publik, login, dan register dibiarkan.
        if (!$route || !$this->memakaiAuth($route)) {
            return $next($request);
        }

        $user = $request->user();

        // Belum login: biar middleware 'auth' yang mengarahkan ke halaman login.
        if (!$user) {
            return $next($request);
        }

        if ($this->diizinkan($user->role, $route->getName(), $route->uri())) {
            return $next($request);
        }

        Log::warning('Akses lintas role ditolak', [
            'user_id' => $user->id,
            'role'    => $user->role,
            'route'   => $route->getName(),
            'url'     => $request->fullUrl(),
            'ip'      => $request->ip(),
        ]);

        abort(403, 'Akses ditolak: halaman ini bukan kewenangan role Anda.');
    }

    /** Apakah rute ini termasuk area login (memakai middleware 'auth')? */
    private function memakaiAuth($route): bool
    {
        foreach ($route->gatherMiddleware() as $middleware) {
            if (!is_string($middleware)) {
                continue;
            }
            if ($middleware === 'auth'
                || str_starts_with($middleware, 'auth:')
                || $middleware === \App\Http\Middleware\Authenticate::class) {
                return true;
            }
        }

        return false;
    }

    /** Apakah role ini boleh membuka rute bernama $namaRute? */
    private function diizinkan(?string $role, ?string $namaRute, ?string $uri = null): bool
    {
        // Rute tanpa nama di area login tidak bisa dicocokkan dengan aturan, jadi ditolak
        // (kecuali yang memang terdaftar di COMMON_URI).
        if (!$namaRute) {
            return $uri !== null && in_array(trim($uri, '/'), self::COMMON_URI, true);
        }

        $role   = strtolower(trim((string) $role));
        $daftar = array_merge(self::COMMON, self::BY_ROLE[$role] ?? []);

        return Str::is($daftar, $namaRute);
    }
}