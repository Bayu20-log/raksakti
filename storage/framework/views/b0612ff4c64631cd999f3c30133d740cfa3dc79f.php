<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Omzet Barang</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 10pt; color: #000; }

        /* --- KOP SURAT FORMAL --- */
        /* Padding dan margin diperkecil untuk merapatkan jarak tulisan dengan garis bawah */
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
        .total-row td { font-weight: bold; background-color: #fff; text-transform: uppercase;}
        
        .filters { font-size: 9pt; background-color: #fff; padding: 12px; border: 1px solid #000; color: #000; }
        .filters ul { margin: 5px 0 0 20px; padding: 0; color: #000; }
        .footer-info { text-align: right; margin-top: 30px; font-size: 9pt; font-style: italic; color: #000; }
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

    <h2>Laporan Omzet Barang</h2>
    <p class="periode">Periode Transaksi: <strong><?php echo e($tanggalAwal); ?></strong> s/d <strong><?php echo e($tanggalAkhir); ?></strong></p>

    <table class="table-data">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Nama Produk</th>
                <th>Lokasi</th>
                <th>Kondisi</th>
                <th>Jumlah Keluar</th>
                <th>Harga Jual</th>
                <th>Omzet Item</th>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $data; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><?php echo e(\Carbon\Carbon::parse($row['tanggal'])->format('d/m/Y H:i')); ?></td>
                    <td style="text-align: left;"><strong><?php echo e($row['nama_barang']); ?></strong></td>
                    <td><?php echo e($row['lokasi']); ?></td>
                    <td><?php echo e($row['kondisi']); ?></td>
                    <td><?php echo e($row['jumlah_keluar']); ?></td>
                    <td>Rp <?php echo e(number_format($row['harga_jual'], 0, ',', '.')); ?></td>
                    <td style="font-weight: bold; color: #f97316;">Rp <?php echo e(number_format($row['omzet_item'], 0, ',', '.')); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <tr class="total-row">
                <td colspan="6" style="text-align: right; padding-right: 15px;">Total Omzet Penjualan</td>
                <td style="color: #f97316;">Rp <?php echo e(number_format($total_omzet, 0, ',', '.')); ?></td>
            </tr>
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

    <p class="footer-info">
        Dicetak oleh <strong><?php echo e($username); ?></strong> pada <strong><?php echo e($tanggalCetak); ?></strong>
    </p>
</body>
</html><?php /**PATH /home/vol10_1/infinityfree.com/if0_42591371/htdocs/resources/views/omzet/print.blade.php ENDPATH**/ ?>