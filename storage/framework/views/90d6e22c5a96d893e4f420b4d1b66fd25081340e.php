<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Idle Stock</title>
    <style>
        body { 
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; 
            font-size: 10pt; 
            color: #000; 
        }

        /* --- KOP SURAT FORMAL BAYU --- */
        .kop-surat-container { width: 100%; padding-bottom: 6px; } 
        .kop-surat-wrapper { border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 15px; } 
        .kop-table { width: 100%; border-collapse: collapse; }
        .kop-logo { width: 15%; text-align: left; vertical-align: middle; }
        
        /* Foto profil bulat & proporsional gaya Bayu */
        .kop-logo img { width: 80px; height: 80px; object-fit: cover; border-radius: 50%; } 
        
        .kop-text { width: 70%; text-align: center; vertical-align: middle; }
        .kop-text h1 { margin: 0; font-size: 26pt; color: #f97316; letter-spacing: 1px; font-weight: bold; text-transform: uppercase; }
        .kop-text h3 { margin: 3px 0; font-size: 12pt; color: #000; font-weight: bold; text-transform: uppercase; }
        .kop-text p { margin: 2px 0; color: #000; font-size: 10pt; }
        .kop-spacer { width: 15%; }

        /* --- JUDUL LAPORAN GAYA BAYU --- */
        .judul { 
            text-align: center; 
            font-size: 14pt; 
            font-weight: bold; 
            text-decoration: underline; 
            margin-bottom: 5px; 
            text-transform: uppercase; 
            color: #000; 
        }
        .nomor { 
            text-align: center; 
            font-size: 10.5pt; 
            margin-bottom: 20px; 
            color: #000; 
        }

        /* --- TABEL DATA BORDER HITAM FORMAL BAYU --- */
        table { width: 100%; border-collapse: collapse; }
        .table-data { margin-top: 15px; margin-bottom: 20px; }
        .table-data th, .table-data td { 
            border: 1px solid #000; 
            padding: 9px 8px; 
            text-align: center; 
            vertical-align: middle; 
        }
        .table-data th { 
            background-color: #fff; 
            color: #000; 
            font-weight: bold; 
            text-transform: uppercase; 
            font-size: 10pt; 
        }

        .text-left { text-align: left !important; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }

        /* --- BADGE STATUS --- */
        .badge { 
            padding: 3px 8px; 
            font-weight: bold; 
            border-radius: 4px; 
            font-size: 8.5pt; 
            display: inline-block; 
        }
        .badge-idle { background-color: #ffebe9; color: #d9381e; border: 1px solid #d9381e; }
        .badge-perhatian { background-color: #fff8e6; color: #d97706; border: 1px solid #d97706; }
        .badge-aktif { background-color: #ecfdf5; color: #059669; border: 1px solid #059669; }

        /* --- KETERANGAN & RINGKASAN FSN --- */
        .keterangan-fsn { font-size: 9pt; margin-top: 4px; }
        .keterangan-fsn td { border: 1px solid #000; padding: 5px 8px; vertical-align: top; }
        .ringkasan-fsn { width: 60%; margin-top: 6px; }
        .ringkasan-fsn th, .ringkasan-fsn td { border: 1px solid #000; padding: 5px 8px; text-align: center; font-size: 9pt; }

        /* --- TANDA TANGAN FORMAL BAYU --- */
        .ttd-container { width: 100%; margin-top: 40px; text-align: center; }
        .ttd-box { width: 48%; display: inline-block; vertical-align: top; }
        .ttd-name { margin-top: 75px; font-weight: bold; text-decoration: underline; color: #000; }
    </style>
</head>
<body>

    <!-- KOP SURAT FORMAL BAYU -->
    <div class="kop-surat-wrapper">
        <div class="kop-surat-container">
            <table class="kop-table">
                <tr>
                    <td class="kop-logo">
                        <?php if(Auth::check() && Auth::user()->photo && file_exists(public_path('storage/' . Auth::user()->photo))): ?>
                            <img src="<?php echo e(public_path('storage/' . Auth::user()->photo)); ?>" alt="Foto Profil">
                        <?php elseif(Auth::check() && Auth::user()->photo && file_exists(public_path(Auth::user()->photo))): ?>
                            <img src="<?php echo e(public_path(Auth::user()->photo)); ?>" alt="Foto Profil">
                        <?php else: ?>
                            <img src="<?php echo e(public_path('images/logo_or.png')); ?>" alt="Logo Default">
                        <?php endif; ?>
                    </td>
                    <td class="kop-text">
                        <h1><?php echo e(Auth::check() ? strtoupper(Auth::user()->nama_toko ?? 'RAKSAKTI') : 'RAKSAKTI'); ?></h1>
                        <h3>Sistem Informasi Manajemen Gudang & Logistik Terpadu</h3>
                        <p><?php echo e(Auth::check() ? (Auth::user()->alamat_toko ?? 'Jl. Soekarno Hatta KM.15') : 'Jl. Soekarno Hatta KM.15'); ?></p>
                        <p>
                            Email: <?php echo e(Auth::check() ? Auth::user()->email : 'admin@gmail.com'); ?> | 
                            Telp: <?php echo e((Auth::check() && Auth::user()->phone) ? Auth::user()->phone : '081142389833'); ?>

                        </p>
                    </td>
                    <td class="kop-spacer"></td>
                </tr>
            </table>
        </div>
    </div>
    <!-- END KOP SURAT -->

    <!-- JUDUL LAPORAN -->
    <?php
        $fsnPeriode = \App\Http\Controllers\DashboardGudangController::FSN_PERIODE_HARI;
        $fsnFast    = \App\Http\Controllers\DashboardGudangController::FSN_TOR_FAST;
        $fsnSlow    = \App\Http\Controllers\DashboardGudangController::FSN_TOR_SLOW;
        $badgeFsn   = ['success' => 'badge-aktif', 'warning' => 'badge-perhatian', 'danger' => 'badge-idle'];
        $jumlahFsn  = collect($items)->countBy('badge_color');
    ?>

    <div class="judul">LAPORAN IDLE STOCK (ANALISIS FSN)</div>
    <div class="nomor">
        Periode Analisis (<?php echo e($fsnPeriode); ?> hari): <strong><?php echo e($periode ?? "-"); ?></strong> &bull; Tanggal Cetak: <strong><?php echo e(now()->translatedFormat('j F Y, H:i')); ?></strong>
    </div>

    <p style="margin-bottom: 6px;">
        Berikut adalah klasifikasi persediaan barang dengan analisis FSN (<em>Fast, Slow, Non-moving</em>)
        berdasarkan <em>Turn Over Ratio</em> (TOR) selama <?php echo e($fsnPeriode); ?> hari:
    </p>

    <table class="keterangan-fsn">
        <tr>
            <td style="width: 50%;">
                <strong>Rumus</strong><br>
                Rata-rata Persediaan = (Stok Awal + Stok Akhir) &divide; 2<br>
                TOR = Pemakaian &divide; Rata-rata Persediaan<br>
                <span style="font-size: 8pt;">Pemakaian = barang keluar selain Penghapusan &amp; Retur.</span>
            </td>
            <td style="width: 50%;">
                <strong>Klasifikasi</strong><br>
                Fast Moving: TOR &gt; <?php echo e($fsnFast); ?><br>
                Slow Moving: TOR <?php echo e($fsnSlow); ?> s/d <?php echo e($fsnFast); ?><br>
                Non Moving: TOR &lt; <?php echo e($fsnSlow); ?>

            </td>
        </tr>
    </table>

    <!-- TABEL DATA BORDER HITAM FORMAL -->
    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 4%;">NO</th>
                <th style="width: 8%;">KODE BARANG</th>
                <th style="width: 20%;">NAMA BARANG</th>
                <th style="width: 7%;">STOK AKHIR</th>
                <th style="width: 9%;">PEMAKAIAN (<?php echo e($fsnPeriode); ?> HARI)</th>
                <th style="width: 9%;">RATA-RATA PERSEDIAAN</th>
                <th style="width: 7%;">TOR</th>
                <th style="width: 11%;">KATEGORI FSN</th>
                <th style="width: 14%;">TERAKHIR KELUAR</th>
                <th style="width: 11%;">TIDAK BERGERAK</th>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php
                $hari       = $item['hari_idle_num'] ?? 0;
                $badgeClass = $badgeFsn[$item['badge_color'] ?? 'danger'] ?? 'badge-idle';
            ?>
            <tr>
                <td class="text-center"><?php echo e($index + 1); ?></td>
                <td class="text-center"><?php echo e($item['kode_barang'] ?? '-'); ?></td>
                <td class="text-left"><strong><?php echo e($item['nama_barang'] ?? '-'); ?></strong></td>
                <td class="text-center"><strong><?php echo e(number_format($item['stok'] ?? 0, 0, ',', '.')); ?></strong></td>
                <td class="text-center"><?php echo e(number_format($item['keluar_periode'] ?? 0, 0, ',', '.')); ?></td>
                <td class="text-center"><?php echo e(number_format($item['rata_persediaan'] ?? 0, 1, ',', '.')); ?></td>
                <td class="text-center"><strong><?php echo e(number_format($item['tor'] ?? 0, 2, ',', '.')); ?></strong></td>
                <td class="text-center">
                    <span class="badge <?php echo e($badgeClass); ?>"><?php echo e($item['kategori_fsn'] ?? '-'); ?></span>
                </td>
                <td class="text-center"><?php echo e($item['terakhir_bergerak'] ?? '-'); ?></td>
                <td class="text-center"><?php echo e(number_format($hari, 0, ',', '.')); ?> hari</td>
            </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr>
                <td colspan="10" class="text-center" style="padding: 15px; font-style: italic;">
                    Tidak ada data barang.
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <table class="ringkasan-fsn">
        <thead>
            <tr>
                <th>Fast Moving</th>
                <th>Slow Moving</th>
                <th>Non Moving</th>
                <th>Total Barang</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?php echo e(number_format($jumlahFsn['success'] ?? 0, 0, ',', '.')); ?></td>
                <td><?php echo e(number_format($jumlahFsn['warning'] ?? 0, 0, ',', '.')); ?></td>
                <td><?php echo e(number_format($jumlahFsn['danger'] ?? 0, 0, ',', '.')); ?></td>
                <td><strong><?php echo e(number_format(count($items), 0, ',', '.')); ?></strong></td>
            </tr>
        </tbody>
    </table>

    <p style="margin-top: 10px; font-size: 9pt;">
        <em>* Laporan ini diproduksi otomatis sebagai acuan evaluasi rotasi persediaan barang. Batas klasifikasi TOR mengacu pada literatur analisis FSN; periode <?php echo e($fsnPeriode); ?> hari ditetapkan berdasarkan wawancara dengan pelaku UMKM.</em>
    </p>

    <!-- TANDA TANGAN FORMAL BAYU -->
    <div class="ttd-container">
        <div class="ttd-box">
            Mengetahui,<br>
            Kepala Gudang / Supervisor
            <div class="ttd-name">( .................................... )</div>
        </div>
        <div class="ttd-box">
            Petugas Gudang,<br>
            <div class="ttd-name"><?php echo e($printedBy ?? (Auth::check() ? Auth::user()->name : 'Petugas Gudang')); ?></div>
        </div>
    </div>

</body>
</html><?php /**PATH /home/vol10_1/infinityfree.com/if0_42591371/htdocs/resources/views/dashboard/idle_stock_pdf.blade.php ENDPATH**/ ?>