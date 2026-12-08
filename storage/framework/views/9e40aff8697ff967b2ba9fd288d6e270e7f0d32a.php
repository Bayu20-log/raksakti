<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Stok Barang</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 10pt; color: #000; }

        /* --- KOP SURAT FORMAL --- */
        .kop-surat-container { width: 100%; padding-bottom: 6px; } 
        .kop-surat-wrapper { border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 15px; } 
        .kop-table { width: 100%; border-collapse: collapse; }
        .kop-logo { width: 15%; text-align: left; vertical-align: middle; }
        
        /* Foto dibuat bulat dan proporsional */
        .kop-logo img { width: 80px; height: 80px; object-fit: cover; border-radius: 50%; } 
        
        .kop-text { width: 70%; text-align: center; vertical-align: middle; }
        .kop-text h1 { margin: 0; font-size: 26pt; color: #f97316; letter-spacing: 1px; font-weight: bold; text-transform: uppercase; }
        .kop-text h3 { margin: 3px 0; font-size: 12pt; color: #000; font-weight: bold; text-transform: uppercase; }
        .kop-text p { margin: 2px 0; color: #000; font-size: 10pt; }
        .kop-spacer { width: 15%; }

        h2 { text-align: center; font-size: 14pt; margin-bottom: 5px; color: #000; text-transform: uppercase; font-weight: bold; }
        .periode { text-align: center; margin-top: 0; margin-bottom: 20px; font-size: 10pt; color: #000; }
        
        .table-data { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .table-data th, .table-data td { border: 1px solid #000; padding: 8px 5px; text-align: center; }
        .table-data th { background-color: #fff; color: #000; text-transform: uppercase; font-size: 9pt; font-weight: bold; }
        .table-data td.text-left { text-align: left; padding-left: 10px; }

        /* Badge Status di PDF */
        .status-badge { display: inline-block; padding: 2px 7px; border-radius: 4px; font-size: 8pt; font-weight: bold; text-transform: uppercase; }
        .status-aman { background-color: #dcfce7; color: #166534; }
        .status-rendah { background-color: #fef9c3; color: #854d0e; }
        .status-kritis { background-color: #fee2e2; color: #991b1b; }
        .status-habis { background-color: #f1f5f9; color: #475569; }
        
        .filters { font-size: 9pt; background-color: #fff; padding: 12px; border: 1px solid #000; color: #000; }
        .filters ul { margin: 5px 0 0 20px; padding: 0; color: #000; }
        .footer { text-align: right; margin-top: 30px; font-size: 9pt; font-style: italic; color: #000; }
    </style>
</head>
<body>

    <!-- KOP SURAT BARU -->
    <div class="kop-surat-wrapper">
        <div class="kop-surat-container">
            <table class="kop-table">
                <tr>
                    <td class="kop-logo">
                        <!-- Memanggil foto profil user, fallback ke logo default jika belum ada -->
                        <?php if(Auth::check() && Auth::user()->photo): ?>
                            <img src="<?php echo e(public_path(Auth::user()->photo)); ?>" alt="Foto Profil">
                        <?php else: ?>
                            <img src="<?php echo e(public_path('images/logo_or.png')); ?>" alt="Logo Default">
                        <?php endif; ?>
                    </td>
                    <td class="kop-text">
                        <!-- Mengambil nama toko dan detail kontak dari profil user -->
                        <h1><?php echo e(Auth::check() ? strtoupper(Auth::user()->nama_toko) : 'NAMA TOKO'); ?></h1>
                        <h3>Sistem Informasi Manajemen Gudang & Logistik Terpadu</h3>
                        <p><?php echo e(Auth::check() ? Auth::user()->alamat_toko : 'Alamat Toko Belum Diatur'); ?></p>
                        <p>
                            Email: <?php echo e(Auth::check() ? Auth::user()->email : '-'); ?> | 
                            Telp: <?php echo e((Auth::check() && Auth::user()->phone) ? Auth::user()->phone : '-'); ?>

                        </p>
                    </td>
                    <td class="kop-spacer"></td>
                </tr>
            </table>
        </div>
    </div>
    <!-- END KOP SURAT -->

    <h2>Laporan Stok Barang</h2>
    <p class="periode">Periode Data: <strong><?php echo e($tanggalAwal); ?></strong> s/d <strong><?php echo e($tanggalAkhir); ?></strong></p>
    
    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 9%;">Kode</th>
                <th style="width: 26%;">Nama Produk</th>
                <th style="width: 15%;">Lokasi</th>
                <th style="width: 11%;">Masuk</th>
                <th style="width: 11%;">Keluar</th>
                <th style="width: 14%;">Stok Akhir</th>
                <th style="width: 14%;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $data; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(is_array($item) && array_key_exists('kode_barang', $item)): ?>
                    <?php
                        $namaLokasi = is_array($item['lokasi'] ?? null)
                            ? ($item['lokasi']['nama_lokasi'] ?? '-')
                            : ($item['lokasi'] ?? '-');
                        $status = strtoupper($item['status'] ?? '-');
                        $statusClass = 'status-' . strtolower($status);
                        $batas = ceil($item['batas_rendah'] ?? 0);
                    ?>
                    <tr>
                        <td><?php echo e($item['kode_barang']); ?></td>
                        <td class="text-left"><strong><?php echo e($item['nama_barang']); ?></strong></td>
                        <td><?php echo e($namaLokasi); ?></td>
                        <td style="color: #000; font-weight: bold;">+<?php echo e(number_format($item['total_masuk'])); ?></td>
                        <td style="color: #f97316; font-weight: bold;">-<?php echo e(number_format($item['total_keluar'])); ?></td>
                        <td style="font-weight: bold; font-size: 11pt;">
                            <?php echo e(number_format($item['stok_akhir'])); ?>

                            <?php if($batas > 0): ?>
                                <div style="font-size: 7.5pt; font-weight: normal; color: #555;">batas <?php echo e(number_format($batas)); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-badge <?php echo e($statusClass); ?>"><?php echo e($status); ?></span>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
    
    <div class="filters">
        <strong>Filter Diterapkan:</strong>
        <ul>
            <?php $__currentLoopData = $filters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if($value): ?>
                    <li><?php echo e($label); ?>: <strong><?php echo e($value); ?></strong></li>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
    
    <div class="footer">
        Dicetak oleh <strong><?php echo e($username); ?></strong> pada <strong><?php echo e($tanggalCetak); ?></strong>
    </div>

</body>
</html><?php /**PATH /home/vol10_1/infinityfree.com/if0_42591371/htdocs/resources/views/laporan/print.blade.php ENDPATH**/ ?>