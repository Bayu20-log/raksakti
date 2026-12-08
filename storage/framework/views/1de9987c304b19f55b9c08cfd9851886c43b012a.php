<?php $__env->startSection('content'); ?>
<?php
    // Tanggal tampilan "27 Februari 2026" (nilai Y-m-d tetap dipakai untuk input & link)
    $tglDariTampil   = \Carbon\Carbon::parse($formattedDateFrom)->locale('id')->translatedFormat('j F Y');
    $tglSampaiTampil = \Carbon\Carbon::parse($formattedDateTo)->locale('id')->translatedFormat('j F Y');
    $sedangMencari   = filled(request('search')) || filled(request('pemasok_id'));

    // [Tambahan Pemasok] Kontribusi (%) = nilai pasokan pemasok / total nilai pasokan semua pemasok
    // pada periode ini (dasar yang sama dengan donut Top Pemasok di dashboard)
    $totalNominalPeriode = $totalNominalPeriode ?? 0;
    $persenKontribusi = function ($nominal) use ($totalNominalPeriode) {
        return $totalNominalPeriode > 0 ? ((float) $nominal / $totalNominalPeriode) * 100 : 0;
    };
?>
<style>
  /* =========================================================
     1. BASE & DESKTOP STYLES
     ========================================================= */
  .detail-pasokan-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 24px 16px;
    font-family: 'Inter', system-ui, -apple-system, sans-serif;
  }

  .detail-header-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px 24px;
    margin-bottom: 20px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
  }

  .detail-header-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 16px;
  }

  .detail-title-group h2 {
    font-size: 20px;
    font-weight: 700;
    color: #1e293b;
    margin: 0 0 4px 0;
  }

  .detail-title-group p {
    font-size: 13px;
    color: #64748b;
    margin: 0;
  }

  /* Filter Bar & Input Search */
  .filter-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding-top: 16px;
    border-top: 1px solid #f1f5f9;
  }

  .filter-search-group {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
    max-width: 500px;
  }

  .search-input-wrap {
    position: relative;
    flex: 1;
  }

  .search-input-wrap input {
    width: 100%;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    padding: 10px 16px 10px 40px;
    font-size: 13px;
    color: #334155;
    outline: none;
    box-sizing: border-box;
    background: #ffffff;
    transition: all 0.2s;
  }
  .search-input-wrap input:focus {
    border-color: #0f172a;
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
  }

  .search-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 14px;
    color: #94a3b8;
    background: none;
    border: none;
    cursor: pointer;
  }

  /* TOMBOL FILTER BULAT GELAP */
  .btn-filter-icon-round {
    width: 42px;
    height: 42px;
    background: #1e293b;
    color: #ffffff;
    border: none;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.2s ease, transform 0.1s ease;
  }
  .btn-filter-icon-round:hover {
    background: #0f172a;
  }
  .btn-filter-icon-round:active {
    transform: scale(0.96);
  }

  .btn-back-dash {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 8px 14px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s;
  }
  .btn-back-dash:hover { background: #e2e8f0; color: #1e293b; }

  /* Table Card Desktop */
  .table-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    overflow: hidden;
  }

  .pasokan-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: 13px;
  }

  .pasokan-table th {
    background: #f8fafc;
    color: #475569;
    font-weight: 600;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    padding: 12px 16px;
    border-bottom: 1px solid #e2e8f0;
  }

  .pasokan-table td {
    padding: 14px 16px;
    border-bottom: 1px solid #f1f5f9;
    color: #334155;
    vertical-align: middle;
  }

  /* [Tambahan Pemasok] kolom Kontribusi (%) */
  .kontribusi-wrap { display: flex; flex-direction: column; align-items: flex-end; gap: 4px; }
  .kontribusi-bar { width: 80px; height: 6px; background: #f1f5f9; border-radius: 4px; overflow: hidden; }
  .kontribusi-bar span { display: block; height: 100%; background: #f97316; border-radius: 4px; }
  .info-tanpa-pasokan {
    margin-top: 12px; padding: 10px 14px; font-size: 13px; color: #475569;
    background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px;
  }
  .info-tanpa-pasokan a { color: #2563eb; font-weight: 600; text-decoration: none; }

  .badge-freq {
    background: #eff6ff;
    color: #2563eb;
    padding: 4px 10px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 12px;
    display: inline-block;
  }

  /* Paginasi Desktop */
  .pagination-container {
    padding: 16px 20px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
    background: #ffffff;
  }

  .pagination-links .pagination {
    display: flex;
    align-items: center;
    gap: 4px;
    list-style: none;
    margin: 0;
    padding: 0;
  }

  .pagination-links .page-item .page-link,
  .pagination-links nav span[aria-current="page"] span, 
  .pagination-links nav a {
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    padding: 0 10px;
    border-radius: 8px !important;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #475569;
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
  }

  .pagination-links .page-item.active .page-link, 
  .pagination-links nav span[aria-current="page"] span {
    background-color: #2563eb !important;
    border-color: #2563eb !important;
    color: #ffffff !important;
    font-weight: 600;
  }

  /* =========================================================
     2. MODAL POP-UP STYLES (SOLID BACKGROUND)
     ========================================================= */
  .custom-modal-overlay {
    display: none;
    position: fixed;
    top: 0; 
    left: 0; 
    width: 100vw; 
    height: 100vh;
    background-color: rgba(15, 23, 42, 0.65) !important;
    z-index: 999999 !important;
    align-items: center;
    justify-content: center;
    padding: 16px;
    box-sizing: border-box;
  }

  .custom-modal-overlay.show { 
    display: flex !important; 
  }

  .custom-modal-card {
    background-color: #ffffff !important;
    opacity: 1 !important;
    border-radius: 16px;
    width: 100%;
    max-width: 440px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35) !important;
    overflow: hidden;
    position: relative;
    z-index: 1000000 !important;
    border: 1px solid #e2e8f0;
    animation: modalPop 0.2s ease-out;
  }

  @keyframes modalPop {
    from { opacity: 0; transform: scale(0.95); }
    to { opacity: 1; transform: scale(1); }
  }

  .modal-head {
    padding: 18px 20px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #ffffff !important;
  }

  .modal-head h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
  }

  .btn-close-modal {
    background: none;
    border: none;
    font-size: 22px;
    color: #94a3b8;
    cursor: pointer;
    line-height: 1;
  }
  .btn-close-modal:hover { color: #334155; }

  .modal-body {
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 16px;
    background: #ffffff !important;
  }

  .form-group-custom {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }

  .form-group-custom label {
    font-size: 12px;
    font-weight: 600;
    color: #475569;
  }

  .form-group-custom input[type="date"],
  .form-group-custom select {
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 9px 12px;
    font-size: 13px;
    color: #1e293b;
    outline: none;
    width: 100%;
    box-sizing: border-box;
    background: #ffffff !important;
  }

  .date-range-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
  }

  .checkbox-group {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #f8fafc;
    padding: 12px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    cursor: pointer;
  }

  .checkbox-group input[type="checkbox"] {
    width: 16px;
    height: 16px;
    accent-color: #2563eb;
    cursor: pointer;
  }

  .checkbox-group span {
    font-size: 12px;
    font-weight: 500;
    color: #334155;
  }

  .modal-footer {
    padding: 14px 20px;
    background: #f8fafc !important;
    border-top: 1px solid #f1f5f9;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
  }

    .btn-pdf-export {
        background-color: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
        border-radius: 20px; /* Bentuk rounded pill elegan */
        padding: 9px 18px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
    }

    .btn-pdf-export:hover {
        background-color: #dc2626;
        color: #ffffff;
        border-color: #dc2626;
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.25);
        transform: translateY(-1px);
    }  

  .btn-reset-filter {
    background: #ffffff;
    color: #64748b;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 9px 16px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
  }
  .btn-reset-filter:hover { background: #f1f5f9; color: #334155; }

  .btn-apply-filter {
    background: #2563eb;
    color: #ffffff;
    border: none;
    border-radius: 8px;
    padding: 9px 18px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
  }
  .btn-apply-filter:hover { background: #1d4ed8; }

  /* =========================================================
     3. CONTROL VISIBILITY & MOBILE STYLES
     ========================================================= */
  .show-on-desktop { display: block; }
  .show-on-mobile { display: none; }

  @media (max-width: 768px) {
    .show-on-desktop { display: none !important; }
    .show-on-mobile { display: flex !important; }

    .detail-pasokan-container { padding: 12px 8px; }
    .detail-header-card { padding: 14px 12px; border-radius: 10px; }

    .detail-header-top {
      flex-direction: column;
      align-items: stretch;
      gap: 12px;
    }

    .btn-back-dash {
      width: 100%;
      box-sizing: border-box;
      justify-content: center;
    }

    .filter-bar {
      flex-direction: column;
      align-items: stretch;
      gap: 10px;
    }

    .filter-search-group {
      max-width: 100%;
      width: 100%;
    }

    /* Mobile Card List */
    .pemasok-m-list {
      flex-direction: column;
      gap: 12px;
      padding: 12px;
    }

    .pemasok-m-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 12px;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }

    .pemasok-m-head {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      border-bottom: 1px solid #f1f5f9;
      padding-bottom: 8px;
    }

    .pemasok-m-body {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
      font-size: 12px;
      background: #f8fafc;
      padding: 8px 10px;
      border-radius: 8px;
    }

    .pemasok-m-footer {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: #f0fdf4;
      padding: 8px 12px;
      border-radius: 8px;
      border: 1px solid #dcfce7;
    }

    /* Paginasi Mobile Ringkas */
    .pagination-container-mobile {
      padding: 12px;
      border-top: 1px solid #f1f5f9;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 10px;
      background: #ffffff;
    }
  }
</style>

<div class="detail-pasokan-container">
    
    <?php if(session('info_tanggal')): ?>
        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 16px; background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; border-radius: 10px; padding: 10px 14px; font-size: 13px;" role="status">
            <span>ℹ️ <?php echo e(session('info_tanggal')); ?></span>
            <button type="button" aria-label="Tutup" onclick="this.parentElement.remove()" style="background: none; border: none; color: #1e40af; font-size: 16px; line-height: 1; cursor: pointer; padding: 0;">&times;</button>
        </div>
    <?php endif; ?>

    <!-- Header & Filter Bar -->
    <div class="detail-header-card">
        <div class="detail-header-top">
            <div class="detail-title-group">
                <h2>Laporan Detail Pasokan Pemasok</h2>
                <p>Monitoring kontribusi barang masuk per pemasok periode <b><?php echo e($tglDariTampil); ?></b> s/d <b><?php echo e($tglSampaiTampil); ?></b></p>
            </div>
            <a href="<?php echo e(route('dashboard.gudang', ['date_from' => $formattedDateFrom, 'date_to' => $formattedDateTo])); ?>" class="btn-back-dash">
                &larr; Kembali ke Dashboard
            </a>
        </div>

        <div class="filter-bar">
            <!-- FORM UTAMA SEARCH & FILTER -->
            <form action="<?php echo e(route('pemasok.detail-pasokan')); ?>" method="GET" id="mainSearchForm" class="filter-search-group">
                <input type="hidden" name="pemasok_id" value="<?php echo e(request('pemasok_id', $selectedPemasokId ?? '')); ?>">
                <input type="hidden" name="date_from" value="<?php echo e($formattedDateFrom); ?>">
                <input type="hidden" name="date_to" value="<?php echo e($formattedDateTo); ?>">
                <?php if(request('show_all')): ?>
                    <input type="hidden" name="show_all" value="1">
                <?php endif; ?>

                <div class="search-input-wrap">
                    <button type="submit" class="search-icon" title="Cari">🔍</button>
                    <input type="text" name="search" placeholder="Cari nama pemasok, PIC, atau email..." value="<?php echo e(request('search')); ?>">
                </div>

                <button type="button" class="btn-filter-icon-round" onclick="toggleModalFilter()" title="Filter Laporan">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="4" y1="21" x2="4" y2="14"></line>
                        <line x1="4" y1="10" x2="4" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12" y2="3"></line>
                        <line x1="20" y1="21" x2="20" y2="16"></line>
                        <line x1="20" y1="12" x2="20" y2="3"></line>
                        <line x1="1" y1="14" x2="7" y2="14"></line>
                        <line x1="9" y1="8" x2="15" y2="8"></line>
                        <line x1="17" y1="16" x2="23" y2="16"></line>
                    </svg>
                </button>
            </form>

            <a href="<?php echo e(route('pemasok.export-pdf', ['pemasok_id' => $selectedPemasokId ?? '', 'date_from' => $formattedDateFrom, 'date_to' => $formattedDateTo, 'search' => request('search'), 'show_all' => request('show_all')])); ?>" 
               target="_blank" class="btn-pdf-export">
               <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="12" y1="18" x2="12" y2="12"></line>
                <polyline points="9 15 12 18 15 15"></polyline>
            </svg>
              Export PDF
            </a>
        </div>
    </div>

    <!-- Tabel Data Pemasok -->
    <div class="table-card">
        
        <!-- 1. TAMPILAN DESKTOP -->
        <div class="show-on-desktop" style="overflow-x: auto;">
            <table class="pasokan-table">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">No</th>
                        <th>Nama Pemasok</th>
                        <th>Kontak / PIC</th>
                        <th style="text-align: center;">Frekuensi Transaksi</th>
                        <th style="text-align: right;">Total Barang Masuk</th>
                        <th style="text-align: right;">Total Nominal</th>
                        
                        <th style="text-align: right;" title="Porsi dari total nilai pasokan semua pemasok pada periode ini">Kontribusi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $pemasoks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $pemasok): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $nomorUrut = method_exists($pemasoks, 'firstItem') ? ($pemasoks->firstItem() + $index) : ($index + 1);
                        ?>
                        <tr>
                            <td style="text-align: center; font-weight: 600; color: #94a3b8;"><?php echo e($nomorUrut); ?></td>
                            <td>
                                <div style="font-weight: 600; color: #0f172a;"><?php echo e($pemasok->nama_pemasok); ?></div>
                                <div style="font-size: 12px; color: #64748b;"><?php echo e($pemasok->email ?? '-'); ?></div>
                            </td>
                            <td>
                                <div style="font-weight: 500;"><?php echo e($pemasok->nama_pic ?? '-'); ?></div>
                                <div style="font-size: 12px; color: #64748b;"><?php echo e($pemasok->no_telepon ?? '-'); ?></div>
                            </td>
                            <td style="text-align: center;">
                                <span class="badge-freq">
                                    <?php echo e(number_format($pemasok->total_transaksi, 0, ',', '.')); ?> transaksi
                                </span>
                            </td>
                            <td style="text-align: right; font-weight: 700; color: #0f172a;">
                                <?php echo e(number_format($pemasok->total_barang_masuk, 0, ',', '.')); ?> unit
                            </td>
                            <td style="text-align: right; font-weight: 700; color: #16a34a;">
                                Rp <?php echo e(number_format($pemasok->total_nominal, 0, ',', '.')); ?>

                            </td>
                            
                            <?php $persen = $persenKontribusi($pemasok->total_nominal); ?>
                            <td style="text-align: right;">
                                <div class="kontribusi-wrap">
                                    <strong style="color: #0f172a;"><?php echo e(number_format($persen, 1, ',', '.')); ?>%</strong>
                                    <div class="kontribusi-bar"><span style="width: <?php echo e(min(100, round($persen, 1))); ?>%;"></span></div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            
                            <td colspan="7" style="padding: 32px; text-align: center; color: #94a3b8;">
                                <?php if($sedangMencari): ?>
                                    Data pemasok yang dicari tidak ditemukan pada periode ini.
                                <?php else: ?>
                                    Belum ada pasokan barang masuk pada periode ini.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Paginasi Desktop -->
            <?php if(method_exists($pemasoks, 'hasPages') && ($pemasoks->hasPages() || $pemasoks->total() > 0)): ?>
                <div class="pagination-container">
                    <div style="font-size: 13px; color: #64748b;">
                        Menampilkan <b><?php echo e($pemasoks->firstItem() ?? 0); ?></b> - <b><?php echo e($pemasoks->lastItem() ?? 0); ?></b> dari <b><?php echo e(number_format($pemasoks->total(), 0, ',', '.')); ?></b> pemasok
                    </div>
                    <div class="pagination-links">
                        <?php echo e($pemasoks->appends(request()->query())->links('pagination::bootstrap-4')); ?>

                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- 2. TAMPILAN MOBILE -->
        <div class="show-on-mobile pemasok-m-list">
            <?php $__empty_1 = true; $__currentLoopData = $pemasoks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $pemasok): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                    $nomorUrut = method_exists($pemasoks, 'firstItem') ? ($pemasoks->firstItem() + $index) : ($index + 1);
                ?>
                <div class="pemasok-m-card">
                    <div class="pemasok-m-head">
                        <div>
                            <span style="font-size: 10px; font-weight: 700; color: #94a3b8;">#<?php echo e($nomorUrut); ?></span>
                            <strong style="color: #0f172a; font-size: 14px; display: block;"><?php echo e($pemasok->nama_pemasok); ?></strong>
                            <span style="font-size: 11px; color: #64748b;"><?php echo e($pemasok->email ?? '-'); ?></span>
                        </div>
                        <span class="badge-freq">
                            <?php echo e(number_format($pemasok->total_transaksi, 0, ',', '.')); ?> transaksi
                        </span>
                    </div>

                    <div class="pemasok-m-body">
                        <div>
                            <span style="color: #64748b; font-size: 10px; display: block;">PIC / KONTAK</span>
                            <strong style="color: #334155;"><?php echo e($pemasok->nama_pic ?? '-'); ?></strong>
                            <div style="color: #64748b; font-size: 11px;"><?php echo e($pemasok->no_telepon ?? '-'); ?></div>
                        </div>
                        <div>
                            <span style="color: #64748b; font-size: 10px; display: block;">TOTAL PASOKAN</span>
                            <strong style="color: #0f172a; font-size: 13px;"><?php echo e(number_format($pemasok->total_barang_masuk, 0, ',', '.')); ?> unit</strong>
                        </div>
                    </div>

                    <div class="pemasok-m-footer">
                        <span style="font-size: 11px; color: #166534; font-weight: 700;">TOTAL NOMINAL</span>
                        <strong style="color: #15803d; font-size: 14px;">Rp <?php echo e(number_format($pemasok->total_nominal, 0, ',', '.')); ?></strong>
                    </div>

                    
                    <?php $persen = $persenKontribusi($pemasok->total_nominal); ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; font-size: 12px; color: #64748b;">
                        <span>Kontribusi nilai pasokan</span>
                        <span style="display: flex; align-items: center; gap: 8px;">
                            <span class="kontribusi-bar"><span style="width: <?php echo e(min(100, round($persen, 1))); ?>%;"></span></span>
                            <strong style="color: #0f172a;"><?php echo e(number_format($persen, 1, ',', '.')); ?>%</strong>
                        </span>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div style="padding: 24px 12px; text-align: center; color: #94a3b8; font-size: 13px;">
                    <?php if($sedangMencari): ?>
                        Data pemasok yang dicari tidak ditemukan pada periode ini.
                    <?php else: ?>
                        Belum ada pasokan barang masuk pada periode ini.
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Paginasi Mobile -->
            <?php if(method_exists($pemasoks, 'hasPages') && ($pemasoks->hasPages() || $pemasoks->total() > 0)): ?>
                <div class="pagination-container-mobile">
                    <div style="font-size: 12px; color: #64748b;">
                        Halaman <b><?php echo e($pemasoks->currentPage()); ?></b> dari <b><?php echo e($pemasoks->lastPage()); ?></b>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <?php if($pemasoks->onFirstPage()): ?>
                            <span style="padding: 6px 12px; background: #f1f5f9; color: #cbd5e1; border-radius: 6px; font-size: 12px; font-weight: 600;">&larr; Prev</span>
                        <?php else: ?>
                            <a href="<?php echo e($pemasoks->appends(request()->query())->previousPageUrl()); ?>" 
                               style="padding: 6px 12px; background: #ffffff; color: #2563eb; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600;">
                                &larr; Prev
                            </a>
                        <?php endif; ?>

                        <?php if($pemasoks->hasMorePages()): ?>
                            <a href="<?php echo e($pemasoks->appends(request()->query())->nextPageUrl()); ?>" 
                               style="padding: 6px 12px; background: #ffffff; color: #2563eb; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600;">
                                Next &rarr;
                            </a>
                        <?php else: ?>
                            <span style="padding: 6px 12px; background: #f1f5f9; color: #cbd5e1; border-radius: 6px; font-size: 12px; font-weight: 600;">Next &rarr;</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    </div>

    
    <?php if(!request()->boolean('show_all') && !$sedangMencari && ($jumlahTanpaPasokan ?? 0) > 0): ?>
        <div class="info-tanpa-pasokan">
            <?php echo e(number_format($jumlahTanpaPasokan, 0, ',', '.')); ?> pemasok tidak ada pasokan pada periode ini.
            <a href="<?php echo e(route('pemasok.detail-pasokan', array_merge(request()->except('page'), ['date_from' => $formattedDateFrom, 'date_to' => $formattedDateTo, 'show_all' => 1]))); ?>">Tampilkan</a>
        </div>
    <?php endif; ?>
</div>

<!-- =========================================================
     4. MODAL POP-UP FILTER
     ========================================================= -->
<div class="custom-modal-overlay" id="modalFilterBackdrop" onclick="handleBackdropClick(event)">
    <div class="custom-modal-card">
        <div class="modal-head">
            <h3>Filter Laporan Pasokan</h3>
            <button type="button" class="btn-close-modal" onclick="toggleModalFilter()">&times;</button>
        </div>
        <form action="<?php echo e(route('pemasok.detail-pasokan')); ?>" method="GET" id="modalFilterForm" novalidate>
            <!-- Simpan nilai kata kunci pencarian saat ini -->
            <input type="hidden" name="search" id="hiddenSearchInput" value="<?php echo e(request('search')); ?>">

            <div class="modal-body">
                <div class="form-group-custom">
                    <label>Pemasok Spesifik:</label>
                    <select name="pemasok_id">
                        <option value="">-- Semua Pemasok --</option>
                        <?php $__currentLoopData = $listPemasok; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($p->id); ?>" <?php echo e(($selectedPemasokId ?? '') == $p->id ? 'selected' : ''); ?>>
                                <?php echo e($p->nama_pemasok); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div class="form-group-custom">
                    <label>Rentang Tanggal:</label>
                    <div class="date-range-grid">
                        <input type="date" name="date_from" id="modal_date_from" value="<?php echo e($formattedDateFrom); ?>" max="<?php echo e($formattedDateTo); ?>">
                        <input type="date" name="date_to" id="modal_date_to" value="<?php echo e($formattedDateTo); ?>" min="<?php echo e($formattedDateFrom); ?>">
                    </div>
                    <div id="modalDateError" style="display: none; font-size: 12px; color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; padding: 6px 8px;"></div>
                </div>

                <label class="checkbox-group">
                    <input type="checkbox" name="show_all" value="1" <?php echo e(request('show_all') ? 'checked' : ''); ?>>
                    <span>Tampilkan semua pemasok (termasuk 0 transaksi)</span>
                </label>
            </div>

            <div class="modal-footer">
                <a href="<?php echo e(route('pemasok.detail-pasokan')); ?>" class="btn-reset-filter">Reset Filter</a>
                <button type="submit" class="btn-apply-filter">Terapkan Filter</button>
            </div>
        </form>
    </div>
</div>

<script>
  function toggleModalFilter() {
    const backdrop = document.getElementById('modalFilterBackdrop');
    backdrop.classList.toggle('show');
  }

  function handleBackdropClick(event) {
    if (event.target.id === 'modalFilterBackdrop') {
      toggleModalFilter();
    }
  }

  // Tutup modal dengan tombol Esc
  document.addEventListener('keydown', function (e) {
    const backdrop = document.getElementById('modalFilterBackdrop');
    if (e.key === 'Escape' && backdrop.classList.contains('show')) backdrop.classList.remove('show');
  });

  // Validasi rentang tanggal di modal
  const modalFrom  = document.getElementById('modal_date_from');
  const modalTo    = document.getElementById('modal_date_to');
  const modalError = document.getElementById('modalDateError');

  function cekTanggalModal(saatSubmit) {
    modalTo.min   = modalFrom.value || '';
    modalFrom.max = modalTo.value || '';

    let teks = '';
    if (saatSubmit && (!modalFrom.value || !modalTo.value)) {
      teks = 'Tanggal awal dan akhir wajib diisi.';
    } else if (modalFrom.value && modalTo.value && modalFrom.value > modalTo.value) {
      teks = 'Tanggal awal tidak boleh lebih besar dari tanggal akhir.';
    }
    modalError.textContent   = teks;
    modalError.style.display = teks ? 'block' : 'none';
    return teks === '';
  }

  modalFrom?.addEventListener('change', () => cekTanggalModal(false));
  modalTo?.addEventListener('change', () => cekTanggalModal(false));

  // Sinkronkan isi input pencarian + cek tanggal sebelum form disubmit
  document.getElementById('modalFilterForm')?.addEventListener('submit', function (e) {
    if (!cekTanggalModal(true)) {
      e.preventDefault();
      return;
    }
    const mainSearchValue = document.querySelector('#mainSearchForm input[name="search"]')?.value || '';
    document.getElementById('hiddenSearchInput').value = mainSearchValue;
  });
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/vol10_1/infinityfree.com/if0_42591371/htdocs/resources/views/pemasok/detail_pasokan.blade.php ENDPATH**/ ?>