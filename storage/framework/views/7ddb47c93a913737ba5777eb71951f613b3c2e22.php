<?php $__env->startSection('content'); ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

<style>
    .sn-wrap { font-family: 'Inter', sans-serif; color: #000; }

    .sn-header {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border-radius: 20px;
        padding: 1.5rem 1.75rem;
        color: #fff;
        margin-bottom: 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .sn-header-title { font-weight: 700; font-size: 1.4rem; margin-bottom: 0.2rem; }
    .sn-header-subtitle { color: #94a3b8; font-size: 0.86rem; }

    .sn-btn-primary {
        background: #f97316;
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 0.55rem 1.25rem;
        font-size: 0.88rem;
        font-weight: 600;
        white-space: nowrap;
        box-shadow: 0 6px 16px rgba(249,115,22,0.3);
    }

    .sn-btn-primary:hover { background: #ea6a0c; color: #fff; }

    .sn-legend {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.75rem;
        margin-bottom: 1.25rem;
    }

    .sn-legend-pills { display: flex; gap: 0.5rem; flex-wrap: wrap; }

    .sn-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.76rem;
        font-weight: 700;
        padding: 0.3rem 0.75rem;
        border-radius: 999px;
    }

    .sn-hint { font-size: 0.8rem; color: #64748b; }

    .sn-item-card {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 3px 12px rgba(15,23,42,0.05);
        padding: 1.1rem 1.4rem;
        margin-bottom: 0.85rem;
        transition: box-shadow 0.15s ease;
    }

    .sn-item-card:hover { box-shadow: 0 8px 20px rgba(15,23,42,0.08); }

    .sn-item-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .sn-item-name { font-weight: 700; font-size: 1rem; color: #0f172a; margin-bottom: 0.3rem; }

    .sn-chips { display: flex; gap: 0.5rem; flex-wrap: wrap; margin-top: 0.5rem; }

    .sn-chip {
        background: #f8fafc;
        border-radius: 10px;
        padding: 0.4rem 0.75rem;
        font-size: 0.78rem;
        color: #475569;
    }

    .sn-chip strong { color: #0f172a; }

    .sn-item-actions { display: flex; align-items: center; gap: 0.6rem; flex-shrink: 0; }

    .sn-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .sn-summary-card {
        background: #fff;
        border-radius: 16px;
        padding: 1rem 1.2rem;
        box-shadow: 0 3px 12px rgba(15,23,42,0.05);
        display: flex;
        align-items: center;
        gap: 0.75rem;
        transition: transform 0.15s ease;
    }

    .sn-summary-card:hover { transform: translateY(-2px); }

    .sn-summary-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .sn-summary-count { font-size: 1.4rem; font-weight: 700; color: #0f172a; line-height: 1; }
    .sn-summary-label { font-size: 0.76rem; color: #64748b; font-weight: 600; }

    .sn-status-hint { font-size: 0.8rem; color: #64748b; margin-top: 0.5rem; }

    .sn-filter-pill {
        border: none;
        cursor: pointer;
        transition: all 0.15s ease;
        outline: none;
    }

    .sn-filter-pill:focus {
        outline: none;
    }

    .sn-filter-pill:hover { transform: translateY(-1px); filter: brightness(0.95); }

    .sn-filter-pill.active {
        box-shadow: 0 0 0 2px currentColor inset;
        font-weight: 700;
    }

    .sn-btn-ghost .sn-chevron {
        transition: transform 0.2s ease;
        display: inline-block;
    }

    .sn-btn-ghost[aria-expanded="true"] .sn-chevron {
        transform: rotate(180deg);
    }

    .sn-btn-ghost {
        background: #f1f5f9;
        color: #334155;
        border: none;
        border-radius: 10px;
        padding: 0.45rem 1rem;
        font-size: 0.8rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        cursor: pointer;
        transition: background 0.15s ease, transform 0.15s ease;
    }

    .sn-btn-ghost:hover { background: #e2e8f0; color: #0f172a; transform: translateY(-1px); }
    .sn-btn-ghost:active { transform: translateY(0); }

    .sn-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        cursor: pointer;
        transition: background 0.15s ease, transform 0.15s ease;
    }

    .sn-btn-primary:active { transform: translateY(0) scale(0.98); }

    .sn-breakdown {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px dashed #e2e8f0;
        font-size: 0.86rem;
        color: #334155;
    }

    .sn-breakdown-step { margin-bottom: 0.9rem; }
    .sn-breakdown-step:last-child { margin-bottom: 0; }

    .sn-breakdown-title { font-weight: 700; color: #0f172a; margin-bottom: 0.35rem; }
    .sn-breakdown-desc { color: #64748b; margin-bottom: 0.3rem; line-height: 1.5; }
    .sn-breakdown-conclusion {
        margin-top: 1rem;
        background: #f1f5f9;
        border-radius: 10px;
        padding: 0.6rem 0.9rem;
        color: #0f172a;
    }
    .sn-breakdown-source { margin-top: 0.6rem; font-size: 0.75rem; color: #94a3b8; }

    .sn-formula-calc {
        font-family: 'Inter', sans-serif;
        font-size: 0.86rem;
        color: #f97316;
        font-weight: 700;
        background: #fff7ed;
        padding: 0.4rem 0.75rem;
        border-radius: 8px;
        display: inline-block;
        margin-top: 0.3rem;
    }

    .sn-adc-zero-note {
        margin-top: 0.75rem;
        background: #fef9c3;
        color: #854d0e;
        border-radius: 10px;
        padding: 0.6rem 0.9rem;
        font-size: 0.82rem;
    }

    .sn-section-title {
        font-weight: 700;
        font-size: 1.05rem;
        color: #0f172a;
        margin-bottom: 1rem;
    }

    .sn-history-box {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 3px 12px rgba(15,23,42,0.05);
        padding: 1.25rem 1.5rem;
    }

    .sn-history-item {
        border-radius: 14px;
        background: #f8fafc;
        padding: 0.85rem 1rem;
        margin-bottom: 0.6rem;
        display: flex;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .sn-history-item:last-child { margin-bottom: 0; }
    .sn-history-title { font-weight: 700; color: #0f172a; font-size: 0.9rem; }
    .sn-history-message { font-size: 0.82rem; color: #64748b; margin-top: 0.15rem; }
    .sn-history-time { font-size: 0.76rem; color: #94a3b8; white-space: nowrap; }

    .sn-empty {
        text-align: center;
        padding: 2.5rem 1rem;
        color: #94a3b8;
    }
</style>

<div class="sn-wrap">
<div class="container py-4">

    <div class="sn-header">
        <div>
            <div class="sn-header-title">Monitoring &amp; Notifikasi Stok</div>
            <div class="sn-header-subtitle">Evaluasi kondisi stok seluruh barang berdasarkan batas minimum otomatis</div>
        </div>
        <form method="POST" action="<?php echo e(route('stock-notifications.evaluate')); ?>">
            <?php echo csrf_field(); ?>
            <button type="submit" class="sn-btn-primary"><i class="fa-solid fa-arrows-rotate"></i> Evaluasi Sekarang</button>
        </form>
    </div>

    <?php if(session('success')): ?>
        <div class="alert alert-success"><?php echo e(session('success')); ?></div>
    <?php endif; ?>

    <?php
        // Skema warna mengikuti standar manajemen risiko:
        // Aman = biru, Rendah = hijau, Kritis = kuning, Habis = merah
        // Aman = hijau, Rendah = kuning, Kritis = oranye, Habis = merah tua
        $statusColors = [
            'aman'   => ['bg' => '#16a34a', 'text' => '#ffffff', 'label' => 'Aman', 'icon' => 'fa-circle-check'],
            'rendah' => ['bg' => '#ca8a04', 'text' => '#ffffff', 'label' => 'Rendah', 'icon' => 'fa-circle-info'],
            'kritis' => ['bg' => '#ea580c', 'text' => '#ffffff', 'label' => 'Kritis', 'icon' => 'fa-triangle-exclamation'],
            'habis'  => ['bg' => '#991b1b', 'text' => '#ffffff', 'label' => 'Habis', 'icon' => 'fa-box-open'],
        ];
        $statusHint = [
            'aman'   => 'Stok mencukupi, belum perlu tindakan.',
            'rendah' => 'Mulai mendekati batas, pantau terus.',
            'kritis' => 'Segera pesan ulang, stok hampir menipis.',
            'habis'  => 'Stok kosong, restock sekarang juga.',
        ];
        $statusCounts = $itemStatuses->countBy('status');
    ?>

    
    <div class="sn-summary">
        <?php $__currentLoopData = $statusColors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="sn-summary-card">
                <div class="sn-summary-icon" style="background:<?php echo e($c['bg']); ?>; color:<?php echo e($c['text']); ?>;">
                    <i class="fa-solid <?php echo e($c['icon']); ?>"></i>
                </div>
                <div>
                    <div class="sn-summary-count"><?php echo e($statusCounts[$key] ?? 0); ?></div>
                    <div class="sn-summary-label"><?php echo e($c['label']); ?></div>
                </div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <div class="sn-legend">
        <div class="sn-legend-pills" id="sn-filter-bar">
            <button type="button" class="sn-pill sn-filter-pill active" data-filter="semua" style="background:#e2e8f0; color:#0f172a;">Semua</button>
            <?php $__currentLoopData = $statusColors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <button type="button" class="sn-pill sn-filter-pill" data-filter="<?php echo e($key); ?>" style="background:<?php echo e($c['bg']); ?>; color:<?php echo e($c['text']); ?>;"><?php echo e($c['label']); ?></button>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <div class="sn-hint">💡 Klik "Lihat Perhitungan" untuk melihat rincian rumus Rata-rata Keluar per Hari dan Batas Minimum</div>
    </div>

    <div id="sn-item-list">
    <?php $__empty_1 = true; $__currentLoopData = $itemStatuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php $sc = $statusColors[$item->status] ?? ['bg' => '#f1f5f9', 'text' => '#475569', 'label' => ucfirst($item->status)]; ?>
        <div class="sn-item-card" data-status="<?php echo e($item->status); ?>">
            <div class="sn-item-top">
                <div>
                    <div class="sn-item-name"><?php echo e($item->nama_barang); ?></div>
                    <span class="sn-pill" style="background:<?php echo e($sc['bg']); ?>; color:<?php echo e($sc['text']); ?>;"><?php echo e($sc['label']); ?></span>
                    <div class="sn-status-hint"><?php echo e($statusHint[$item->status] ?? ''); ?></div>
                    <div class="sn-chips">
                        <span class="sn-chip">Stok: <strong><?php echo e($item->stok); ?></strong></span>
                        <span class="sn-chip">Rata-rata Keluar per Hari: <strong><?php echo e($item->adc !== null ? ceil($item->adc) : '-'); ?></strong></span>
                        <span class="sn-chip">Batas Minimum Rendah: <strong><?php echo e($item->low_threshold !== null ? ceil($item->low_threshold) : '-'); ?></strong></span>
                        <span class="sn-chip">Batas Minimum Kritis: <strong><?php echo e($item->critical_threshold !== null ? ceil($item->critical_threshold) : '-'); ?></strong></span>
                    </div>
                </div>
                <div class="sn-item-actions">
                    <a href="<?php echo e(route('item.edit', $item->kode_barang)); ?>?from=stock-notifications#konfigurasi-threshold"
                       class="sn-btn-ghost" style="text-decoration:none;">
                        <i class="fa-solid fa-sliders"></i> Edit Threshold
                    </a>
                    <button class="sn-btn-ghost" type="button" data-bs-toggle="collapse"
                            data-bs-target="#detail-<?php echo e($item->kode_barang); ?>" aria-expanded="false">
                        Lihat Perhitungan <i class="fa-solid fa-chevron-down sn-chevron"></i>
                    </button>
                </div>
            </div>

            <div class="collapse" id="detail-<?php echo e($item->kode_barang); ?>">
                <?php
                    $b = $item->breakdown;
                    // Format angka gaya Indonesia: 2 desimal, koma sebagai pemisah desimal
                    $f = fn ($v) => number_format((float) $v, 2, ',', '.');
                    $kebutuhanNormal   = (float) $b['adc'] * (float) $b['lead_time_days'];
                    $kebutuhanTerburuk = (float) $b['d_max'] * (float) $b['lead_time_max_days'];
                ?>
                <div class="sn-breakdown">
                    <?php if((float) $b['adc'] === 0.0): ?>
                        <div class="sn-adc-zero-note">
                            Barang ini belum pernah ada transaksi keluar, sehingga batas minimum belum bisa dihitung.
                            Sistem otomatis menganggap status minimal <strong>Rendah</strong> supaya tetap dipantau.
                        </div>
                    <?php else: ?>
                        
                        <div class="sn-breakdown-step">
                            <div class="sn-breakdown-title">1. Rata-rata pemakaian per hari (D̄)</div>
                            <div class="sn-breakdown-desc">
                                Sistem melihat <strong>10 hari terakhir yang ada barang keluarnya</strong> (bukan 10 hari kalender).
                                Total barang keluar dibagi jumlah hari dari tanggal pertama sampai tanggal terakhir;
                                hari tanpa pemakaian di antaranya tetap ikut dihitung.
                            </div>
                                                        <?php $hariKosong = (int) $b['valid_days'] - (int) $b['jumlah_rekap']; ?>
                            <div>
                                Data: <strong><?php echo e($b['jumlah_rekap']); ?> hari ada pemakaian</strong>,
                                tersebar dalam <strong><?php echo e($b['valid_days']); ?> hari</strong>
                                (<?php echo e(\Carbon\Carbon::parse($b['tanggal_awal'])->format('d/m/Y')); ?> – <?php echo e(\Carbon\Carbon::parse($b['tanggal_akhir'])->format('d/m/Y')); ?>).
                                <?php if($hariKosong > 0): ?>
                                    Artinya ada <?php echo e($hariKosong); ?> hari tanpa pemakaian di antaranya.
                                <?php endif; ?>
                            </div>
                            <div>Total barang keluar selama itu: <strong><?php echo e(number_format((float) $b['total_outflow'], 0, ',', '.')); ?></strong></div>
                            <div class="sn-formula-calc">
                                D̄ = <?php echo e(number_format((float) $b['total_outflow'], 0, ',', '.')); ?> ÷ <?php echo e($b['valid_days']); ?> hari = <?php echo e($f($b['adc'])); ?> per hari
                            </div>
                        </div>

                        
                        <div class="sn-breakdown-step">
                            <div class="sn-breakdown-title">2. Pemakaian terbanyak dalam sehari (D maks)</div>
                            <div class="sn-breakdown-desc">
                                Hari paling ramai di antara <?php echo e($b['jumlah_rekap']); ?> hari pemakaian tadi.
                                Dipakai untuk berjaga-jaga kalau pemakaian tiba-tiba seramai hari itu.
                            </div>
                            <div class="sn-formula-calc">D maks = <?php echo e($f($b['d_max'])); ?></div>
                        </div>

                        
                        <div class="sn-breakdown-step">
                            <div class="sn-breakdown-title">3. Waktu tunggu barang dari supplier (lead time)</div>
                            <div class="sn-breakdown-desc">
                                Diisi sendiri lewat <em>Edit Threshold</em>: berapa hari barang biasanya datang setelah dipesan (L̄),
                                dan paling lama pernah berapa hari (L maks).
                            </div>
                            <div class="sn-formula-calc">
                                L̄ = <?php echo e($b['lead_time_days']); ?> hari &nbsp;·&nbsp; L maks = <?php echo e($b['lead_time_max_days']); ?> hari
                            </div>
                        </div>

                        
                        <div class="sn-breakdown-step">
                            <div class="sn-breakdown-title">4. Safety stock (stok cadangan)</div>
                            <div class="sn-breakdown-desc">
                                Cadangan untuk kondisi terburuk: pemakaian seramai hari paling ramai <strong>dan</strong>
                                supplier datang paling telat. Dihitung dari kebutuhan terburuk dikurangi kebutuhan normal
                                selama menunggu barang datang.
                            </div>
                            <div>Kebutuhan normal = D̄ × L̄ = <?php echo e($f($b['adc'])); ?> × <?php echo e($b['lead_time_days']); ?> = <strong><?php echo e($f($kebutuhanNormal)); ?></strong></div>
                            <div>Kebutuhan terburuk = D maks × L maks = <?php echo e($f($b['d_max'])); ?> × <?php echo e($b['lead_time_max_days']); ?> = <strong><?php echo e($f($kebutuhanTerburuk)); ?></strong></div>
                            <div class="sn-formula-calc">
                                Safety Stock = <?php echo e($f($kebutuhanTerburuk)); ?> − <?php echo e($f($kebutuhanNormal)); ?> = <?php echo e($f($b['safety_stock'])); ?>

                            </div>
                        </div>

                        
                        <div class="sn-breakdown-step">
                            <div class="sn-breakdown-title">5. Batas Minimum Rendah (titik pesan ulang)</div>
                            <div class="sn-breakdown-desc">
                                Kalau stok turun sampai angka ini, <strong>sudah waktunya memesan</strong>.
                                Jumlah ini cukup untuk dipakai selama menunggu kiriman, ditambah stok cadangan.
                            </div>
                            <div class="sn-formula-calc">
                                Batas Rendah = (D̄ × L̄) + Safety Stock = <?php echo e($f($kebutuhanNormal)); ?> + <?php echo e($f($b['safety_stock'])); ?> = <?php echo e($f($b['low_threshold'])); ?>

                            </div>
                        </div>

                        
                        <div class="sn-breakdown-step">
                            <div class="sn-breakdown-title">6. Batas Minimum Kritis</div>
                            <div class="sn-breakdown-desc">
                                Sama dengan safety stock. Kalau stok sudah di bawah angka ini,
                                <strong>stok cadangan mulai terpakai</strong> dan barang perlu segera dipesan.
                            </div>
                            <div class="sn-formula-calc">
                                Batas Kritis = Safety Stock = <?php echo e($f($b['critical_threshold'])); ?>

                            </div>
                        </div>

                        
                        <div class="sn-breakdown-conclusion">
                            <strong>Kesimpulan:</strong> stok sekarang <strong><?php echo e($item->stok); ?></strong>,
                            <?php if($item->status === 'habis'): ?>
                                stok sudah habis, jadi statusnya <strong>Habis</strong>.
                            <?php elseif($item->status === 'kritis'): ?>
                                sudah di bawah atau sama dengan Batas Kritis (<?php echo e($f($b['critical_threshold'])); ?>), jadi statusnya <strong>Kritis</strong>.
                            <?php elseif($item->status === 'rendah'): ?>
                                sudah di bawah atau sama dengan Batas Rendah (<?php echo e($f($b['low_threshold'])); ?>) tapi masih di atas Batas Kritis (<?php echo e($f($b['critical_threshold'])); ?>), jadi statusnya <strong>Rendah</strong>.
                            <?php else: ?>
                                masih di atas Batas Rendah (<?php echo e($f($b['low_threshold'])); ?>), jadi statusnya <strong>Aman</strong>.
                            <?php endif; ?>
                        </div>

                        <div class="sn-breakdown-source">
                            Rumus safety stock dan titik pesan ulang: Setiawan (2024); konsep reorder point: Afrizal et al. (2025).
                            Angka di bagian atas kartu dibulatkan ke atas.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="sn-item-card sn-empty">Belum ada data barang.</div>
    <?php endif; ?>
    </div>

    <div class="sn-history-box mt-4">
        <div class="sn-section-title">📋 Riwayat Notifikasi Terbaru</div>
        <?php
            $historyBorder = [
                'info'     => '#ca8a04',
                'warning'  => '#ea580c',
                'critical' => '#991b1b',
            ];
        ?>
        <?php $__empty_1 = true; $__currentLoopData = $notifications; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $notif): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php
                [$displayTitle, $displayMessage] = \App\Services\AdaptiveThresholdService::teksTampil($notif, $notif->nama_barang);
                // Notifikasi pemulihan (stok membaik/kembali aman) diberi garis hijau
                $borderColor = $notif->type === 'resolution'
                    ? '#16a34a'
                    : ($historyBorder[$notif->level] ?? '#94a3b8');
            ?>
            <div class="sn-history-item" style="border-left: 4px solid <?php echo e($borderColor); ?>;">
                <div>
                    <div class="sn-history-title"><?php echo e($displayTitle); ?></div>
                    <div class="sn-history-message"><?php echo e($displayMessage); ?></div>
                </div>
                <div class="sn-history-time"><?php echo e(\Carbon\Carbon::parse($notif->created_at)->locale('id')->diffForHumans()); ?></div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="text-muted mb-0">Belum ada notifikasi.</p>
        <?php endif; ?>
    </div>

</div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const filterButtons = document.querySelectorAll('.sn-filter-pill');
        const itemCards = document.querySelectorAll('#sn-item-list > .sn-item-card');

        filterButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                filterButtons.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');

                const filter = btn.getAttribute('data-filter');

                itemCards.forEach(function (card) {
                    if (filter === 'semua' || card.getAttribute('data-status') === filter) {
                        card.style.display = '';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });
    });
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/vol10_1/infinityfree.com/if0_42591371/htdocs/resources/views/stock-notifications/index.blade.php ENDPATH**/ ?>