<?php $__env->startSection('content'); ?>
<?php
    // Format tanggal seragam: "27 Februari 2026"
    $tglDari     = \Carbon\Carbon::parse($dateFrom)->translatedFormat('j F Y');
    $tglSampai   = \Carbon\Carbon::parse($dateTo)->translatedFormat('j F Y');
    $periodeText = $tglDari . ' - ' . $tglSampai;
?>
<style>
  /* --- BASE DESKTOP STYLE --- */
  .pagehead {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    margin-top: 12px;
    margin-bottom: 24px;
  }

  .datepicker-dropdown-wrapper { position: relative; display: inline-block; }
  .btn-datepicker-trigger {
    background: #ffffff; border: 1px solid #d1d5db; border-radius: 8px; padding: 8px 14px;
    font-size: 13px; font-weight: 600; color: #374151; display: flex; align-items: center;
    gap: 8px; cursor: pointer; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05); transition: all 0.2s ease;
  }
  .btn-datepicker-trigger:hover { background: #f9fafb; border-color: #9ca3af; }

  .datepicker-popover {
    display: none; position: absolute; top: calc(100% + 8px); right: 0; width: 320px;
    background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1); z-index: 1000; padding: 12px;
  }
  .datepicker-popover.show { display: block; }

  .preset-list { display: flex; flex-direction: column; gap: 2px; margin-bottom: 12px; }
  .preset-item {
    background: none; border: none; text-align: left; padding: 8px 12px; font-size: 12px;
    font-weight: 600; color: #4b5563; border-radius: 6px; cursor: pointer; transition: all 0.15s ease;
  }
  .preset-item:hover { background: #f3f4f6; color: #111827; }
  .preset-item.active { background: #2563eb; color: #ffffff; }

  .custom-range-box { border-top: 1px solid #f3f4f6; padding-top: 12px; display: flex; flex-direction: column; gap: 8px; }
  .custom-range-inputs { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
  .custom-range-inputs label { font-size: 11px; color: #6b7280; font-weight: 600; display: flex; flex-direction: column; gap: 4px; }
  .custom-range-inputs input[type="date"] {
    width: 100%; font-size: 12px; padding: 5px 8px; border: 1px solid #d1d5db;
    border-radius: 6px; outline: none; color: #1f2937; background: #f9fafb; box-sizing: border-box;
  }

  .popover-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 4px; }
  .date-error { display: none; font-size: 11px; color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; padding: 6px 8px; }
  .date-error.show { display: block; }
  .dbg-alert-info {
    display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 20px;
    background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; border-radius: 10px; padding: 10px 14px; font-size: 13px;
  }
  .dbg-alert-info button { background: none; border: none; color: #1e40af; font-size: 16px; line-height: 1; cursor: pointer; padding: 0; }
  .btn-pop-cancel { background: #f3f4f6; color: #4b5563; border: none; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; }
  .btn-pop-apply { background: #f5921b; color: #ffffff; border: none; padding: 6px 14px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; }
  .btn-pop-apply:hover { background: #d97706; }
  .btn-restok-action { background-color: #2563eb; color: #ffffff; border: none; padding: 5px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; transition: all 0.2s ease; }    
  .btn-restok-action:hover {background-color: #1d4ed8; color: #ffffff; transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.3);}

  .dbg-wrap { max-width: 1200px; margin: 0 auto; padding: 32px 16px 24px; background-color: #f4f6f9; font-family: 'Inter', system-ui, -apple-system, sans-serif; }
  .dbg-title { font-size: 24px; font-weight: 800; margin: 0 0 2px; color: #1f2430; }
  .dbg-subtitle { font-size: 13px; color: #8a8f9c; margin-bottom: 22px; }

  .dbg-card {
      background: #fff; border: 1px solid #e7e9ee; border-radius: 12px; padding: 20px 22px; box-shadow: 0 2px 4px rgba(0,0,0,0.02);
  }
  .dbg-row { display: grid; grid-template-columns: minmax(0, 1fr); gap: 20px; margin-bottom: 20px; }
  /* minmax(0, 1fr): kolom boleh menyempit lebih kecil dari isinya -> tidak offside saat di-zoom */
  .dbg-row-2 { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
  .dbg-row > *, .dbg-card { min-width: 0; }
  /* Tabel yang tetap tidak muat -> scroll di dalam kartu, bukan seluruh halaman */
  .desktop-table { width: 100%; overflow-x: auto; }
  .chart-container, .dbg-chart-box { min-width: 0; max-width: 100%; }
  .chart-container canvas, .dbg-chart-box canvas { max-width: 100%; }

  .dbg-kpi-label { font-size: 12px; color: #8a8f9c; letter-spacing: .5px; font-weight: 700; text-transform: uppercase; }
  .dbg-kpi-value-wrap { display: flex; align-items: center; gap: 10px; margin: 8px 0 4px; }
  .dbg-kpi-badge { width: 28px; height: 28px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: bold; }
  .dbg-kpi-badge.green, .dbg-kpi-badge.red { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
  .dbg-kpi-value { font-size: 32px; font-weight: 800; line-height: 1; }
  .dbg-kpi-value.green { color: #2e9e5b; }
  .dbg-kpi-value.red { color: #d64545; }

  .dbg-card-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; flex-wrap: wrap; gap: 10px; }
  .dbg-card-title { font-size: 15px; font-weight: 700; margin: 0 0 2px; color: #1f2430; }
  .dbg-card-sub { font-size: 12px; color: #8a8f9c; margin: 0; }

  .dbg-select { padding: 5px 10px; border-radius: 8px; font-size: 12px; border: 1px solid #e7e9ee; background: #fff; color: #444; }
  /* Dropdown filter: tinggi sama dengan tombol (32px) + efek hover/fokus */
  .dbg-select {
    height: 32px; box-sizing: border-box; cursor: pointer; outline: none;
    transition: border-color .2s, background-color .2s, box-shadow .2s;
  }
  .dbg-select:hover { border-color: #1e293b; background-color: #f8fafc; box-shadow: 0 2px 6px rgba(15, 23, 42, .08); }
  .dbg-select:focus { border-color: #f97316; box-shadow: 0 0 0 3px rgba(249, 115, 22, .15); }
  .dbg-btn-export { background: #ef4444; color: #fff; border: none; padding: 7px 16px; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }

  .dbg-badge { padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 600; display: inline-block; }
  /* Warna status disamakan dengan halaman Notifikasi Stok (threshold): Rendah kuning tua,
     Kritis oranye, Habis merah tua; latar penuh + teks putih */
  .dbg-badge.habis  { background: #991b1b; color: #fff; }
  .dbg-badge.kritis { background: #ea580c; color: #fff; }
  .dbg-badge.rendah { background: #ca8a04; color: #fff; }
  .dbg-badge.aman { background: #e6f4ea; color: #2e9e5b; }

  .dbg-prio-row { display: flex; align-items: center; padding: 10px 4px; border-bottom: 1px solid #f5f6f8; font-size: 13px; }
  .dbg-prio-num { width: 26px; font-weight: 700; color: #a3a8b3; }
  .dbg-prio-name { flex: 1; font-weight: 600; color: #1f2430; }
  .dbg-prio-note { color: #8a8f9c; font-size: 12px; margin-left: 12px; }

  #prioTableContainer .pagination-wrapper {
      display: flex; align-items: center; justify-content: space-between; padding-top: 16px; margin-top: 12px; border-top: 1px solid #f1f5f9; font-size: 13px; color: #64748b;
  }
  #prioTableContainer .pagination { display: flex; align-items: center; gap: 4px; list-style: none; margin: 0; padding: 0; }
  #prioTableContainer .pagination .page-item .page-link,
  #prioTableContainer nav span[aria-current="page"] span, #prioTableContainer nav a {
      display: flex; align-items: center; justify-content: center; min-width: 32px; height: 32px; padding: 0 10px; border-radius: 8px !important; border: 1px solid #e2e8f0; background: #ffffff; color: #475569; font-size: 13px; font-weight: 500; text-decoration: none;
  }
  #prioTableContainer .pagination .page-item.active .page-link, #prioTableContainer nav span[aria-current="page"] span {
      background-color: #2563eb !important; border-color: #2563eb !important; color: #ffffff !important; font-weight: 600;
  }
  .chart-container { position: relative; width: 100%; height: 250px; }

  /* Element Mobile Card (Hanya muncul di HP) */
  .m-card-list { display: none; flex-direction: column; gap: 10px; }
  .m-card-item { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; font-size: 13px; }
  .m-card-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px; }
  .m-card-body { display: flex; flex-direction: column; gap: 4px; color: #475569; font-size: 12px; }

  /* Helper Style Responsif untuk Paginasi */
  .m-pagination-box {
    margin-top: 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    color: #64748b;
    flex-wrap: wrap;
    gap: 8px;
  }

  /* Custom Pagination Mobile-Friendly khusus Prioritas Tindakan */
  .prio-mobile-pagination {
      display: none;
      align-items: center;
      justify-content: center;
      gap: 8px;
  }

  /* --- Kartu Kadaluarsa: tinggi sama, paginasi selalu di bawah --- */
  .dbg-card-flex { display: flex; flex-direction: column; }
  .dbg-card-flex > div:first-child { flex: 1; display: flex; flex-direction: column; }
  .dbg-card-flex .dbg-card-body { flex: 1; display: flex; flex-direction: column; }
  .dbg-empty {
    flex: 1; min-height: 180px; display: flex; flex-direction: column; align-items: center; justify-content: center;
    gap: 6px; color: #94a3b8; font-size: 13px; background: #fafafa; border: 1px dashed #e2e8f0; border-radius: 8px; text-align: center; padding: 20px;
  }
  .dbg-empty-icon { font-size: 28px; }
  .dbg-table-kad td { vertical-align: middle; }
  .dbg-kad-title-wrap { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
  .dbg-batch-badge { padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 700; white-space: nowrap; }
  .dbg-aksi-keluar { background: #f59e0b; color: #ffffff !important; border-color: #f59e0b !important; }
  .dbg-aksi-keluar:hover { background: #d97706; }
  .dbg-aksi-group { display: flex; gap: 4px; justify-content: flex-end; }
  .dbg-aksi-group a { padding: 4px 8px; border-radius: 6px; text-decoration: none; font-size: 11px; font-weight: 600; white-space: nowrap; border: 1px solid #dc2626; }
  .dbg-aksi-musnah { background: #dc2626; color: #ffffff; }
  .dbg-aksi-musnah:hover { background: #b91c1c; color: #ffffff; }
  .dbg-aksi-retur { background: #ffffff; color: #dc2626; }
  .dbg-aksi-retur:hover { background: #fef2f2; color: #dc2626; }

  /* --- Kartu Grafik (Top 5 & Top Pemasok): struktur & tinggi identik agar sejajar --- */
  .dbg-chart-card { display: flex; flex-direction: column; }
  .dbg-chart-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 2px; }
  .dbg-chart-head .dbg-card-title { margin: 0; }
  .dbg-chart-sub { margin-bottom: 16px; }
  .dbg-chart-box { position: relative; width: 100%; height: 280px; }
  .dbg-chart-foot {
    margin-top: auto; font-size: 12px; color: #4b5563; background: #f9fafb;
    padding: 8px 12px; border-radius: 6px; border: 1px solid #e5e7eb;
  }
  .dbg-chart-box + .dbg-chart-foot { margin-top: 16px; }

  /* Tombol seragam (gaya tombol "Ekspor" di halaman Laporan): putih, garis gelap, sudut 8px.
     Dipakai untuk Export PDF dan Detail Pemasok supaya semua tombol di dashboard sama. */
  .dbg-btn-outline {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px; white-space: nowrap;
    height: 32px; padding: 0 12px; box-sizing: border-box; border-radius: 8px;
    font-size: 12px; font-weight: 600; line-height: 1; text-decoration: none; cursor: pointer;
    color: #1e293b; background: #fff; border: 1px solid #1e293b;
    transition: background .2s, color .2s;
  }
  .dbg-btn-outline:hover, .dbg-btn-outline:focus-visible { color: #fff; background: #1e293b; text-decoration: none; }
  /* Judul kartu grafik dibuat setinggi tombol, supaya kartu kiri & kanan sejajar presisi */
  .dbg-chart-head { min-height: 32px; }
  /* Tombol ikon saja (Detail Pemasok) + tulisan kecil saat hover */
  .dbg-btn-ikon { width: 32px; padding: 0; position: relative; }
  .dbg-btn-ikon::after {
    content: attr(data-tooltip); position: absolute; right: calc(100% + 9px); top: 50%;
    padding: 5px 9px; border-radius: 6px; background: #1e293b; color: #fff;
    font-size: 11px; font-weight: 600; white-space: nowrap; pointer-events: none;
    opacity: 0; transform: translate(4px, -50%); transition: opacity .15s, transform .15s; z-index: 5;
  }
  .dbg-btn-ikon::before {
    content: ''; position: absolute; right: calc(100% + 4px); top: 50%;
    border: 5px solid transparent; border-left-color: #1e293b; border-right: 0;
    opacity: 0; transform: translate(4px, -50%); transition: opacity .15s, transform .15s; pointer-events: none;
  }
  .dbg-btn-ikon:hover::after, .dbg-btn-ikon:hover::before,
  .dbg-btn-ikon:focus-visible::after, .dbg-btn-ikon:focus-visible::before { opacity: 1; transform: translate(0, -50%); }
  .dbg-chart-empty { min-height: 280px; }

  /* Layar tanggung (tablet / laptop kecil): kartu kadaluarsa ditumpuk agar tabel tidak sempit */
  @media (min-width: 769px) and (max-width: 1100px) {
    .dbg-row-kadaluarsa, .dbg-row-chart { grid-template-columns: minmax(0, 1fr) !important; }
  }

  /* --- 📱 OPTIMASI MOBILE SPESIFIK & RAPI (MAX-WIDTH: 768px) --- */
  @media (max-width: 768px) {
    .dbg-wrap { padding: 12px 8px !important; }
    
    .pagehead { flex-direction: column !important; align-items: stretch !important; gap: 10px !important; }
    .datepicker-dropdown-wrapper { width: 100% !important; }
    .btn-datepicker-trigger { width: 100% !important; justify-content: space-between !important; box-sizing: border-box !important; }
    .datepicker-popover { width: 100% !important; left: 0 !important; right: 0 !important; box-sizing: border-box !important; }

    .dbg-row-2, .dbg-row {
      display: flex !important;
      flex-direction: column !important;
      gap: 14px !important;
      margin-bottom: 14px !important;
    }

    .dbg-card { padding: 14px 12px !important; border-radius: 10px !important; }

    .dbg-card-header {
      flex-direction: column !important;
      align-items: stretch !important;
      gap: 10px !important;
    }
    .dbg-card-header > div:last-child, .dbg-card-header form {
      width: 100% !important;
      display: flex !important;
      gap: 8px !important;
    }
    .dbg-select, .dbg-btn-export, .btn-danger, .dbg-card-header .dbg-btn-outline:not(.dbg-btn-ikon) {
      flex: 1 !important;
      text-align: center !important;
      justify-content: center !important;
    }

    /* Chart khusus HP */
    .chart-container { height: 200px !important; }
    .dbg-chart-box { height: 240px !important; }

    /* UBAH TABEL & ROW BIAYA JADI KARTU DI MOBILE */
    .desktop-table, .desktop-prio-list { display: none !important; }
    .m-card-list { display: flex !important; }

    /* Layout khusus Prioritas Tindakan di Mobile Card */
    .m-prio-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 12px;
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .m-prio-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }
    .m-prio-title-wrap {
      display: flex;
      align-items: center;
      gap: 8px;
      min-width: 0;
    }
    .m-prio-bottom {
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-top: 1px dashed #f1f5f9;
      padding-top: 8px;
      margin-top: 2px;
    }

    /* OPTIMASI PAGINASI DI HP (Sembunyikan deretan angka panjang agar tidak offside) */
    .m-pagination-box {
      flex-direction: column !important;
      align-items: center !important;
      justify-content: center !important;
      gap: 10px !important;
      text-align: center !important;
    }

    #prioTableContainer .pagination-wrapper {
      flex-direction: column !important;
      align-items: center !important;
      justify-content: center !important;
      gap: 8px !important;
    }

    #prioTableContainer .pagination-links .pagination {
      display: none !important;
    }

    .prio-mobile-pagination {
      display: flex !important;
    }
  }

  /* ===== Popup penjelasan Idle Stock (FSN) ===== */
  .fsn-info-btn {
    width: 22px; height: 22px; border-radius: 50%; border: 1px solid #cbd5e1; background: #fff;
    color: #64748b; font: italic 700 12px Georgia, serif; line-height: 1; padding: 0; cursor: pointer;
    display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
  }
  .fsn-info-btn:hover { border-color: #f97316; color: #f97316; }
  .fsn-modal-overlay {
    display: none; position: fixed; inset: 0; z-index: 2000; background: rgba(15, 23, 42, .5);
    align-items: center; justify-content: center; padding: 16px;
  }
  .fsn-modal-overlay.tampil { display: flex; }
  .fsn-modal {
    background: #fff; border-radius: 16px; width: 100%; max-width: 620px; max-height: 90vh;
    overflow-y: auto; box-shadow: 0 20px 50px rgba(0, 0, 0, .25);
  }
  .fsn-modal-head {
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    padding: 18px 22px; border-bottom: 2px solid #f97316;
  }
  .fsn-modal-head h3 { margin: 0; font-size: 17px; font-weight: 700; color: #1f2430; }
  .fsn-modal-close { background: none; border: 0; font-size: 26px; line-height: 1; color: #64748b; cursor: pointer; padding: 0 4px; }
  .fsn-modal-close:hover { color: #1f2430; }
  .fsn-modal-body { padding: 18px 22px 22px; font-size: 14px; color: #334155; line-height: 1.6; }
  .fsn-modal-body p { margin: 0 0 12px; }
  .fsn-modal-rumus {
    background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 14px; margin: 0 0 14px; font-size: 13px;
  }
  .fsn-modal-item { display: flex; gap: 12px; align-items: flex-start; padding: 10px 0; border-bottom: 1px solid #f1f5f9; }
  .fsn-modal-item:last-child { border-bottom: 0; }
  .fsn-modal-warna { width: 18px; height: 18px; border-radius: 5px; flex-shrink: 0; margin-top: 3px; }
  .fsn-modal-catatan { font-size: 12px; color: #8a8f9c; margin-top: 10px; }
</style>

<div class="pagehead">
    <div>
      <h1 style="margin: 0; font-size: 24px; font-weight: 800; color: #1f2430;">Dashboard Gudang</h1>
      <p style="margin: 4px 0 0; font-size: 13px; color: #6b7280;">Update terakhir: <?php echo e(now()->translatedFormat('j F Y, H:i')); ?> WITA</p>
    </div>

    <!-- DATE RANGE PICKER DROPDOWN POPOVER -->
    <div class="datepicker-dropdown-wrapper" id="datePickerWrapper">
        <button type="button" class="btn-datepicker-trigger" id="btnTogglePopover">
            <span style="font-size: 14px;">📅</span>
            <span id="labelSelectedRange">
                <?php echo e($periodeText); ?>

            </span>
            <span style="font-size: 10px; color: #9ca3af; margin-left: 4px;">▼</span>
        </button>

        <div class="datepicker-popover" id="popoverDatePicker">
            <form action="<?php echo e(route('dashboard.gudang')); ?>" method="GET" id="dateFilterForm" novalidate>
                <div class="preset-list">
                    <button type="button" class="preset-item" onclick="selectPreset('today')">Hari Ini</button>
                    <button type="button" class="preset-item" onclick="selectPreset('last_30')">30 Hari Terakhir</button>
                    <button type="button" class="preset-item" onclick="selectPreset('this_month')">Bulan Ini</button>
                    <button type="button" class="preset-item" onclick="selectPreset('last_data', '<?php echo e($lastDataFrom ?? ''); ?>', '<?php echo e($lastDataTo ?? ''); ?>')">
                        <?php echo e($lastDataLabel ?? 'Data Terakhir'); ?>

                    </button>
                </div>

                <div class="custom-range-box" id="boxCustomRange">
                    <div class="custom-range-inputs">
                        <label>
                            <span>Dari:</span>
                            <input type="date" id="input_date_from" name="date_from"
                                   value="<?php echo e($dateFrom->format('Y-m-d')); ?>" max="<?php echo e($dateTo->format('Y-m-d')); ?>">
                        </label>
                        <label>
                            <span>Sampai:</span>
                            <input type="date" id="input_date_to" name="date_to"
                                   value="<?php echo e($dateTo->format('Y-m-d')); ?>" min="<?php echo e($dateFrom->format('Y-m-d')); ?>">
                        </label>
                    </div>
                    <div class="date-error" id="dateError"></div>
                    <div class="popover-actions">
                        <button type="button" class="btn-pop-cancel" onclick="closePopover()">Batal</button>
                        <button type="submit" class="btn-pop-apply">Apply</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

    
    <?php if(session('info_tanggal')): ?>
        <div class="dbg-alert-info" role="status">
            <span>ℹ️ <?php echo e(session('info_tanggal')); ?></span>
            <button type="button" aria-label="Tutup" onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif; ?>

    
    <div class="dbg-row dbg-row-2">
        <div class="dbg-card">
            <div class="dbg-kpi-label">TRANSAKSI BARANG MASUK</div>
            <div class="dbg-kpi-value-wrap">
                <div class="dbg-kpi-badge green">&darr;</div>
                <div class="dbg-kpi-value green"><?php echo e(number_format($kpi['transaksi_masuk'] ?? 0, 0, ',', '.')); ?></div>
                <span style="font-size: 13px; color: #8a8f9c; font-weight: 600;">transaksi</span>
            </div>
            <div class="dbg-kpi-sub" style="font-size:12px; color:#8a8f9c;">
                <?php echo e(number_format($kpi['unit_masuk'] ?? 0, 0, ',', '.')); ?> unit &bull; Periode: <?php echo e($kpi['periode']); ?>

            </div>        
        </div>
        <div class="dbg-card">
            <div class="dbg-kpi-label">TRANSAKSI BARANG KELUAR</div>
            <div class="dbg-kpi-value-wrap">
                <div class="dbg-kpi-badge red">&uarr;</div>
                <div class="dbg-kpi-value red"><?php echo e(number_format($kpi['transaksi_keluar'] ?? 0, 0, ',', '.')); ?></div>
                <span style="font-size: 13px; color: #8a8f9c; font-weight: 600;">transaksi</span>
            </div>
            <div class="dbg-kpi-sub" style="font-size:12px; color:#8a8f9c;">
                <?php echo e(number_format($kpi['unit_keluar'] ?? 0, 0, ',', '.')); ?> unit &bull; Periode: <?php echo e($kpi['periode']); ?>

            </div>
       </div>
    </div>

    
    <div class="dbg-row">
        <div class="dbg-card">
            <div class="dbg-card-header">
                <div>
                    <div class="dbg-card-title">Grafik Tren Transaksi</div>
                    <div class="dbg-card-sub">Jumlah transaksi masuk vs keluar per hari (<?php echo e($tglDari); ?> s/d <?php echo e($tglSampai); ?>)</div>
                </div>
            </div>
            <div class="chart-container">
                <canvas id="trenChart"></canvas>
            </div>
            <div style="font-size:12px; color:#666; margin-top:10px;">
                Total Masuk: <strong><?php echo e(number_format($kpi['transaksi_masuk'] ?? 0, 0, ',', '.')); ?> transaksi</strong> (<?php echo e(number_format($kpi['unit_masuk'] ?? 0, 0, ',', '.')); ?> unit) &nbsp;|&nbsp;
                Total Keluar: <strong><?php echo e(number_format($kpi['transaksi_keluar'] ?? 0, 0, ',', '.')); ?> transaksi</strong> (<?php echo e(number_format($kpi['unit_keluar'] ?? 0, 0, ',', '.')); ?> unit)
            </div>
        </div>
    </div>

    
    <div class="dbg-row">
        <div class="dbg-card">
            <div class="dbg-card-header">
                <div>
                    <div class="dbg-card-title">Prioritas Tindakan</div>
                    <div class="dbg-card-sub">Barang dengan status Habis, Kritis, dan Rendah yang perlu segera direstok</div>
                </div>
                <div style="display:flex; gap:8px; flex-wrap: wrap;">
                    <select id="filterStatusPrio" class="dbg-select">
                    <option value="semua" <?php echo e(request('filter_status') == 'semua' ? 'selected' : ''); ?>>Filter: Semua Status</option>
                    <option value="habis" <?php echo e(request('filter_status') == 'habis' ? 'selected' : ''); ?>>Status: Habis</option>
                    <option value="kritis" <?php echo e(request('filter_status') == 'kritis' ? 'selected' : ''); ?>>Status: Kritis</option>
                    <option value="rendah" <?php echo e(request('filter_status') == 'rendah' ? 'selected' : ''); ?>>Status: Rendah</option>
                    </select>

                    <a href="<?php echo e(route('prioritas-tindakan.export-pdf', ['filter_status' => request('filter_status', 'semua'), 'date_from' => $dateFrom->format('Y-m-d'), 'date_to' => $dateTo->format('Y-m-d')])); ?>" target="_blank" class="dbg-btn-outline">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg> Export PDF
                    </a>
                </div>
            </div>

            <div id="prioTableContainer">
                <!-- DESKTOP PRIORITAS LIST -->
                <div class="desktop-prio-list">
                    <?php $__empty_1 = true; $__currentLoopData = $prioritasTindakan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php 
                            $tag = $item['tag'] ?? 'Aman';
                            $tagClass = strtolower($tag);
                            $nomorUrut = ($prioritasTindakan->currentPage() - 1) * $prioritasTindakan->perPage() + $i + 1;
                        ?>
                        <div class="dbg-prio-row prio-item">            
                            <div style="display: flex; align-items: center; gap: 12px; flex: 1; min-width: 0;">
                                <span class="dbg-prio-num"><?php echo e($nomorUrut); ?></span>
                                <span class="dbg-prio-name"><?php echo e($item['nama']); ?></span>
                            </div>

                            <div style="display: flex; align-items: center; gap: 12px; flex-shrink: 0;">
                                <span class="dbg-badge <?php echo e($tagClass); ?>"><?php echo e($tag); ?></span>
                                <span class="dbg-prio-note"><?php echo e($item['keterangan']); ?></span>

                                <?php if(in_array($tag, ['Habis', 'Kritis', 'Rendah'])): ?>
                                    <a href="<?php echo e(route('barang-masuk.create', ['kode_barang' => $item['kode_barang']])); ?>" class="btn-restok-action" style="text-decoration: none; padding: 4px 10px; font-size: 11px; height: auto;">
                                        + Restok
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="dbg-empty"><span class="dbg-empty-icon">✅</span>Semua stok barang dalam kondisi aman.</div>
                    <?php endif; ?>
                </div>

                <!-- MOBILE PRIORITAS CARD FORMAT (TAMPIL KHUSUS DI HP) -->
                <div class="m-card-list">
                    <?php $__empty_1 = true; $__currentLoopData = $prioritasTindakan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php 
                            $tag = $item['tag'] ?? 'Aman';
                            $tagClass = strtolower($tag);
                            $nomorUrut = ($prioritasTindakan->currentPage() - 1) * $prioritasTindakan->perPage() + $i + 1;
                        ?>
                        <div class="m-prio-card">
                            <div class="m-prio-top">
                                <div class="m-prio-title-wrap">
                                    <span style="font-weight: 700; color: #94a3b8; font-size: 12px;">#<?php echo e($nomorUrut); ?></span>
                                    <strong style="color: #1e293b; font-size: 13px;"><?php echo e($item['nama']); ?></strong>
                                </div>
                                <span class="dbg-badge <?php echo e($tagClass); ?>"><?php echo e($tag); ?></span>
                            </div>
                            <div class="m-prio-bottom">
                                <span style="font-size: 12px; color: #64748b;"><?php echo e($item['keterangan']); ?></span>
                                <?php if(in_array($tag, ['Habis', 'Kritis', 'Rendah'])): ?>
                                    <a href="<?php echo e(route('barang-masuk.create', ['kode_barang' => $item['kode_barang']])); ?>" 
                                       style="padding: 4px 10px; background: #2563eb; color: #ffffff; border-radius: 6px; text-decoration: none; font-size: 11px; font-weight: 600;">
                                        + Restok
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="dbg-empty"><span class="dbg-empty-icon">✅</span>Semua stok barang dalam kondisi aman.</div>
                    <?php endif; ?>
                </div>

                <p id="emptyFilterMsg" style="display:none; color:#8a8f9c; font-size:13px; padding: 10px 4px;">
                    Tidak ada barang dengan status yang dipilih.
                </p>

                <?php if($prioritasTindakan->hasPages() || $prioritasTindakan->total() > 0): ?>
                    <div class="pagination-wrapper">
                        <div class="pagination-info" style="text-align: center; font-size: 12px; color: #64748b;">
                            Menampilkan <b><?php echo e($prioritasTindakan->firstItem() ?? 0); ?></b> - <b><?php echo e($prioritasTindakan->lastItem() ?? 0); ?></b> dari <b><?php echo e(number_format($prioritasTindakan->total(), 0, ',', '.')); ?></b> data
                        </div>

                        <!-- PAGINATION DESKTOP (Nomor Lengkap) -->
                        <div class="pagination-links">
                            <?php echo e($prioritasTindakan->links('pagination::bootstrap-4')); ?>

                        </div>

                        <!-- PAGINATION MOBILE (Ringkas & Pas di HP) -->
                        <div class="prio-mobile-pagination">
                            <?php if($prioritasTindakan->onFirstPage()): ?>
                                <span style="padding: 6px 12px; background: #f1f5f9; color: #cbd5e1; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: not-allowed;">&larr; Prev</span>
                            <?php else: ?>
                                <a href="<?php echo e($prioritasTindakan->appends(request()->query())->previousPageUrl()); ?>" 
                                   style="padding: 6px 12px; background: #ffffff; color: #2563eb; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600;">
                                    &larr; Prev
                                </a>
                            <?php endif; ?>

                            <span style="padding: 6px 12px; background: #f8fafc; color: #334155; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 12px; font-weight: 600;">
                                <?php echo e($prioritasTindakan->currentPage()); ?> / <?php echo e($prioritasTindakan->lastPage()); ?>

                            </span>

                            <?php if($prioritasTindakan->hasMorePages()): ?>
                                <a href="<?php echo e($prioritasTindakan->appends(request()->query())->nextPageUrl()); ?>" 
                                   style="padding: 6px 12px; background: #ffffff; color: #2563eb; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600;">
                                    Next &rarr;
                                </a>
                            <?php else: ?>
                                <span style="padding: 6px 12px; background: #f1f5f9; color: #cbd5e1; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: not-allowed;">Next &rarr;</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>     
        </div>
    </div>

    
    <div class="dbg-row dbg-row-2 dbg-row-kadaluarsa">

        <!-- CARD LEFT: Sudah Kadaluarsa -->
        <div class="dbg-card dbg-card-flex" style="border-top: 3px solid #dc2626;">
            <div>
                <div class="dbg-card-header" style="align-items: center;">
                    <div class="dbg-kad-title-wrap">
                        <div class="dbg-card-title" style="font-size: 16px; font-weight: 700; color: #1e293b; margin: 0;">Sudah Kadaluarsa</div>
                        <?php if($sudahKadaluarsa->total() > 0): ?>
                            <span class="dbg-batch-badge" style="background: #fee2e2; color: #b91c1c;"><?php echo e(number_format($sudahKadaluarsa->total(), 0, ',', '.')); ?> barang</span>
                        <?php endif; ?>
                    </div>

                    <form method="GET" action="<?php echo e(url()->current()); ?>" style="margin: 0;">
                        <?php $__currentLoopData = request()->query(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if(!in_array($key, ['sort_expired', 'expired_page']) && is_string($value)): ?>
                                <input type="hidden" name="<?php echo e($key); ?>" value="<?php echo e($value); ?>">
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <select name="sort_expired" onchange="this.form.submit()" class="dbg-select">
                            <option value="asc" <?php echo e(($sortExpired ?? 'asc') == 'asc' ? 'selected' : ''); ?>>Urutkan: Terlama (ASC)</option>
                            <option value="desc" <?php echo e(($sortExpired ?? '') == 'desc' ? 'selected' : ''); ?>>Urutkan: Terbaru (DESC)</option>
                        </select>
                    </form>
                </div>
                <div class="dbg-card-sub" style="font-size: 13px; color: #64748b; margin-bottom: 12px;">
                    Barang yang melewati tanggal kadaluarsa, segera musnahkan atau retur ke pemasok
                </div>

                <div class="dbg-card-body">
                    <?php if($sudahKadaluarsa->count() > 0): ?>
                        <!-- DESKTOP TABLE -->
                        <div class="desktop-table">
                            <table class="table dbg-table-kad" style="width: 100%; font-size: 13px; border-collapse: collapse; margin-bottom: 0;">
                                <thead>
                                    <tr style="border-bottom: 1px solid #e2e8f0; color: #64748b; text-align: left;">
                                        <th style="padding: 8px; width: 35px; text-align: center;">No</th>
                                        <th style="padding: 8px;">Nama Barang</th>
                                        <th style="padding: 8px; text-align: center;">Sisa</th>
                                        <th style="padding: 8px; text-align: center;">Tgl Kadaluarsa</th>
                                        <th style="padding: 8px; text-align: right;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__currentLoopData = $sudahKadaluarsa; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $hariLewat = (int) \Carbon\Carbon::parse($item->tanggal_kadaluarsa)->diffInDays(\Carbon\Carbon::today());
                                            $paramDasar = ['kode_barang' => $item->kode_barang, 'id_lokasi' => $item->id_lokasi, 'id_kondisi' => $item->id_kondisi, 'jumlah' => $item->sisa, 'harga_jual' => 0];
                                            $urlMusnah = route('barang-keluar.create', $paramDasar + ['catatan' => 'Penghapusan', 'penerima' => Auth::user()->name, 'lokasi_tujuan' => 'Pemusnahan (Kadaluarsa)']);
                                            $urlRetur  = route('barang-keluar.create', $paramDasar + ['catatan' => 'Retur', 'penerima' => $item->nama_pemasok ?? '', 'lokasi_tujuan' => 'Retur ke Pemasok']);
                                        ?>
                                        <tr style="<?php echo e(!$loop->last ? 'border-bottom: 1px solid #f1f5f9;' : ''); ?>">
                                            <td style="padding: 8px; color: #94a3b8; text-align: center; font-weight: 600;">
                                                <?php echo e($sudahKadaluarsa->firstItem() + $index); ?>

                                            </td>
                                            <td style="padding: 8px; font-weight: 600; color: #1e293b;">
                                                <?php echo e($item->nama_barang); ?>

                                                <div style="font-size: 11px; color: #94a3b8; font-weight: normal;">
                                                    Kode: <?php echo e($item->kode_barang); ?> · <?php echo e($item->nama_lokasi ?? '-'); ?> · <?php echo e($item->nama_kondisi ?? '-'); ?>

                                                </div>
                                            </td>
                                            <td style="padding: 8px; text-align: center;">
                                                <?php echo e(number_format($item->sisa, 0, ',', '.')); ?>

                                                <?php if(($item->jumlah_batch ?? 1) > 1): ?>
                                                    <div style="font-size: 11px; color: #94a3b8;"><?php echo e($item->jumlah_batch); ?> batch</div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding: 8px; text-align: center;">
                                                <div style="color: #dc2626; font-weight: 600;"><?php echo e(\Carbon\Carbon::parse($item->tanggal_kadaluarsa)->translatedFormat('j F Y')); ?></div>
                                                <?php if(($item->jumlah_batch ?? 1) > 1): ?>
                                                    <div style="font-size: 11px; color: #94a3b8;">s/d <?php echo e(\Carbon\Carbon::parse($item->tanggal_kadaluarsa_terbaru)->translatedFormat('j F Y')); ?></div>
                                                <?php endif; ?>
                                                <div style="font-size: 11px; color: #94a3b8;">lewat <?php echo e($hariLewat); ?> hari</div>
                                            </td>
                                            <td style="padding: 8px; text-align: right;">
                                                <div class="dbg-aksi-group">
                                                    <a href="<?php echo e($urlMusnah); ?>" class="dbg-aksi-musnah">Musnahkan</a>
                                                    <a href="<?php echo e($urlRetur); ?>" class="dbg-aksi-retur">Retur</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- MOBILE CARD FORMAT -->
                        <div class="m-card-list">
                            <?php $__currentLoopData = $sudahKadaluarsa; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $hariLewat = (int) \Carbon\Carbon::parse($item->tanggal_kadaluarsa)->diffInDays(\Carbon\Carbon::today());
                                    $paramDasar = ['kode_barang' => $item->kode_barang, 'id_lokasi' => $item->id_lokasi, 'id_kondisi' => $item->id_kondisi, 'jumlah' => $item->sisa, 'harga_jual' => 0];
                                    $urlMusnah = route('barang-keluar.create', $paramDasar + ['catatan' => 'Penghapusan', 'penerima' => Auth::user()->name, 'lokasi_tujuan' => 'Pemusnahan (Kadaluarsa)']);
                                    $urlRetur  = route('barang-keluar.create', $paramDasar + ['catatan' => 'Retur', 'penerima' => $item->nama_pemasok ?? '', 'lokasi_tujuan' => 'Retur ke Pemasok']);
                                ?>
                                <div class="m-card-item">
                                    <div class="m-card-head">
                                        <strong style="color: #1e293b; font-size: 13px;"><?php echo e($sudahKadaluarsa->firstItem() + $index); ?>. <?php echo e($item->nama_barang); ?></strong>
                                    </div>
                                    <div class="m-card-body">
                                        <div>Kode: <strong><?php echo e($item->kode_barang); ?></strong></div>
                                        <div>Lokasi: <strong><?php echo e($item->nama_lokasi ?? '-'); ?></strong> · <?php echo e($item->nama_kondisi ?? '-'); ?></div>
                                        <div>Sisa Stok: <strong><?php echo e(number_format($item->sisa, 0, ',', '.')); ?></strong><?php if(($item->jumlah_batch ?? 1) > 1): ?> (<?php echo e($item->jumlah_batch); ?> batch)<?php endif; ?></div>
                                        <div>Kadaluarsa: <strong style="color:#dc2626;"><?php echo e(\Carbon\Carbon::parse($item->tanggal_kadaluarsa)->translatedFormat('j F Y')); ?></strong><?php if(($item->jumlah_batch ?? 1) > 1): ?> s/d <?php echo e(\Carbon\Carbon::parse($item->tanggal_kadaluarsa_terbaru)->translatedFormat('j F Y')); ?><?php endif; ?></div>
                                        <div style="display: flex; gap: 6px; margin-top: 6px;">
                                            <a href="<?php echo e($urlMusnah); ?>" style="flex: 1; text-align: center; padding: 6px; background: #dc2626; color: #fff; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600;">Musnahkan</a>
                                            <a href="<?php echo e($urlRetur); ?>" style="flex: 1; text-align: center; padding: 6px; background: #fff; color: #dc2626; border: 1px solid #dc2626; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600;">Retur</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    <?php else: ?>
                        <div class="dbg-empty">
                            <span class="dbg-empty-icon">👍</span>
                            Tidak ada barang yang sudah kadaluarsa.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if($sudahKadaluarsa->hasPages()): ?>
                <div class="m-pagination-box">
                    <div>
                        Menampilkan <b><?php echo e($sudahKadaluarsa->firstItem()); ?></b> - <b><?php echo e($sudahKadaluarsa->lastItem()); ?></b> dari <b><?php echo e(number_format($sudahKadaluarsa->total(), 0, ',', '.')); ?></b>
                    </div>
                    <div style="display: flex; gap: 4px; align-items: center;">
                        <?php if($sudahKadaluarsa->onFirstPage()): ?>
                            <span style="padding: 4px 8px; background: #f1f5f9; color: #cbd5e1; border-radius: 6px; cursor: not-allowed; font-weight: 600;">&larr; Prev</span>
                        <?php else: ?>
                            <a href="<?php echo e($sudahKadaluarsa->previousPageUrl()); ?>" style="padding: 4px 8px; background: #ffffff; color: #2563eb; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; font-weight: 600;">&larr; Prev</a>
                        <?php endif; ?>

                        <span style="padding: 4px 8px; background: #f8fafc; color: #334155; border: 1px solid #e2e8f0; border-radius: 6px; font-weight: 600;">
                            <?php echo e($sudahKadaluarsa->currentPage()); ?> / <?php echo e($sudahKadaluarsa->lastPage()); ?>

                        </span>

                        <?php if($sudahKadaluarsa->hasMorePages()): ?>
                            <a href="<?php echo e($sudahKadaluarsa->nextPageUrl()); ?>" style="padding: 4px 8px; background: #ffffff; color: #2563eb; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; font-weight: 600;">Next &rarr;</a>
                        <?php else: ?>
                            <span style="padding: 4px 8px; background: #f1f5f9; color: #cbd5e1; border-radius: 6px; cursor: not-allowed; font-weight: 600;">Next &rarr;</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- CARD RIGHT: Segera Kadaluarsa -->
        <div class="dbg-card dbg-card-flex" style="border-top: 3px solid #f59e0b;">
            <div>
                <div class="dbg-card-header" style="align-items: center;">
                    <div class="dbg-kad-title-wrap">
                        <div class="dbg-card-title" style="font-size: 16px; font-weight: 700; color: #1e293b; margin: 0;">Segera Kadaluarsa</div>
                        <?php if($kadaluarsa->total() > 0): ?>
                            <span class="dbg-batch-badge" style="background: #fef3c7; color: #b45309;"><?php echo e(number_format($kadaluarsa->total(), 0, ',', '.')); ?> barang</span>
                        <?php endif; ?>
                    </div>

                    <form method="GET" action="<?php echo e(url()->current()); ?>" style="margin: 0;">
                        <?php $__currentLoopData = request()->query(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if(!in_array($key, ['sort_kadaluarsa', 'kadaluarsa_page']) && is_string($value)): ?>
                                <input type="hidden" name="<?php echo e($key); ?>" value="<?php echo e($value); ?>">
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <select name="sort_kadaluarsa" onchange="this.form.submit()" class="dbg-select">
                            <option value="asc" <?php echo e(($sortKadaluarsa ?? 'asc') == 'asc' ? 'selected' : ''); ?>>Urutkan: Terdekat (ASC)</option>
                            <option value="desc" <?php echo e(($sortKadaluarsa ?? '') == 'desc' ? 'selected' : ''); ?>>Urutkan: Terjauh (DESC)</option>
                        </select>
                    </form>
                </div>
                <div class="dbg-card-sub" style="font-size: 13px; color: #64748b; margin-bottom: 12px;">
                    Barang yang kadaluarsa dalam <?php echo e(\App\Http\Controllers\DashboardGudangController::HARI_SEGERA_KADALUARSA); ?> hari ke depan, keluarkan lebih dulu (FEFO)
                </div>

                <div class="dbg-card-body">
                    <?php if($kadaluarsa->count() > 0): ?>
                        <!-- DESKTOP TABLE -->
                        <div class="desktop-table">
                            <table class="table dbg-table-kad" style="width: 100%; font-size: 13px; border-collapse: collapse; margin-bottom: 0;">
                                <thead>
                                    <tr style="border-bottom: 1px solid #e2e8f0; color: #64748b; text-align: left;">
                                        <th style="padding: 8px; width: 35px; text-align: center;">No</th>
                                        <th style="padding: 8px;">Nama Barang</th>
                                        <th style="padding: 8px; text-align: center;">Sisa</th>
                                        <th style="padding: 8px; text-align: center;">Tgl Kadaluarsa</th>
                                        <th style="padding: 8px; text-align: right;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__currentLoopData = $kadaluarsa; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $sisaHari = (int) \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($item->tanggal_kadaluarsa));
                                            $urlKeluar = route('barang-keluar.create', ['kode_barang' => $item->kode_barang, 'id_lokasi' => $item->id_lokasi, 'id_kondisi' => $item->id_kondisi]);
                                        ?>
                                        <tr style="<?php echo e(!$loop->last ? 'border-bottom: 1px solid #f1f5f9;' : ''); ?>">
                                            <td style="padding: 8px; color: #94a3b8; text-align: center; font-weight: 600;">
                                                <?php echo e($kadaluarsa->firstItem() + $index); ?>

                                            </td>
                                            <td style="padding: 8px; font-weight: 600; color: #1e293b;">
                                                <?php echo e($item->nama_barang); ?>

                                                <div style="font-size: 11px; color: #94a3b8; font-weight: normal;">
                                                    Kode: <?php echo e($item->kode_barang); ?> · <?php echo e($item->nama_lokasi ?? '-'); ?> · <?php echo e($item->nama_kondisi ?? '-'); ?>

                                                </div>
                                            </td>
                                            <td style="padding: 8px; text-align: center;">
                                                <?php echo e(number_format($item->sisa, 0, ',', '.')); ?>

                                                <?php if(($item->jumlah_batch ?? 1) > 1): ?>
                                                    <div style="font-size: 11px; color: #94a3b8;"><?php echo e($item->jumlah_batch); ?> batch</div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding: 8px; text-align: center;">
                                                <div style="color: #d97706; font-weight: 600;"><?php echo e(\Carbon\Carbon::parse($item->tanggal_kadaluarsa)->translatedFormat('j F Y')); ?></div>
                                                <?php if(($item->jumlah_batch ?? 1) > 1 && $item->tanggal_kadaluarsa_terbaru !== $item->tanggal_kadaluarsa): ?>
                                                    <div style="font-size: 11px; color: #94a3b8;">s/d <?php echo e(\Carbon\Carbon::parse($item->tanggal_kadaluarsa_terbaru)->translatedFormat('j F Y')); ?></div>
                                                <?php endif; ?>
                                                <div style="font-size: 11px; color: #94a3b8;"><?php echo e($sisaHari == 0 ? 'kadaluarsa hari ini' : $sisaHari . ' hari lagi'); ?></div>
                                            </td>
                                            <td style="padding: 8px; text-align: right;">
                                                <div class="dbg-aksi-group">
                                                    <a href="<?php echo e($urlKeluar); ?>" class="dbg-aksi-keluar">Keluar &rarr;</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- MOBILE CARD FORMAT -->
                        <div class="m-card-list">
                            <?php $__currentLoopData = $kadaluarsa; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $sisaHari = (int) \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($item->tanggal_kadaluarsa));
                                    $urlKeluar = route('barang-keluar.create', ['kode_barang' => $item->kode_barang, 'id_lokasi' => $item->id_lokasi, 'id_kondisi' => $item->id_kondisi]);
                                ?>
                                <div class="m-card-item">
                                    <div class="m-card-head">
                                        <strong style="color: #1e293b; font-size: 13px;"><?php echo e($kadaluarsa->firstItem() + $index); ?>. <?php echo e($item->nama_barang); ?></strong>
                                    </div>
                                    <div class="m-card-body">
                                        <div>Kode: <strong><?php echo e($item->kode_barang); ?></strong></div>
                                        <div>Lokasi: <strong><?php echo e($item->nama_lokasi ?? '-'); ?></strong> · <?php echo e($item->nama_kondisi ?? '-'); ?></div>
                                        <div>Sisa Stok: <strong><?php echo e(number_format($item->sisa, 0, ',', '.')); ?></strong><?php if(($item->jumlah_batch ?? 1) > 1): ?> (<?php echo e($item->jumlah_batch); ?> batch)<?php endif; ?></div>
                                        <div>Kadaluarsa: <strong style="color:#d97706;"><?php echo e(\Carbon\Carbon::parse($item->tanggal_kadaluarsa)->translatedFormat('j F Y')); ?></strong><?php if(($item->jumlah_batch ?? 1) > 1 && $item->tanggal_kadaluarsa_terbaru !== $item->tanggal_kadaluarsa): ?> s/d <?php echo e(\Carbon\Carbon::parse($item->tanggal_kadaluarsa_terbaru)->translatedFormat('j F Y')); ?><?php endif; ?></div>
                                        <div style="display: flex; margin-top: 6px;">
                                            <a href="<?php echo e($urlKeluar); ?>" style="flex: 1; text-align: center; padding: 6px; background: #f59e0b; color: #fff; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600;">Keluarkan &rarr;</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    <?php else: ?>
                        <div class="dbg-empty">
                            <span class="dbg-empty-icon">📦</span>
                            Tidak ada barang yang kadaluarsa dalam <?php echo e(\App\Http\Controllers\DashboardGudangController::HARI_SEGERA_KADALUARSA); ?> hari ke depan.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if($kadaluarsa->hasPages()): ?>
                <div class="m-pagination-box">
                    <div>
                        Menampilkan <b><?php echo e($kadaluarsa->firstItem()); ?></b> - <b><?php echo e($kadaluarsa->lastItem()); ?></b> dari <b><?php echo e(number_format($kadaluarsa->total(), 0, ',', '.')); ?></b>
                    </div>
                    <div style="display: flex; gap: 4px; align-items: center;">
                        <?php if($kadaluarsa->onFirstPage()): ?>
                            <span style="padding: 4px 8px; background: #f1f5f9; color: #cbd5e1; border-radius: 6px; cursor: not-allowed; font-weight: 600;">&larr; Prev</span>
                        <?php else: ?>
                            <a href="<?php echo e($kadaluarsa->previousPageUrl()); ?>" style="padding: 4px 8px; background: #ffffff; color: #2563eb; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; font-weight: 600;">&larr; Prev</a>
                        <?php endif; ?>

                        <span style="padding: 4px 8px; background: #f8fafc; color: #334155; border: 1px solid #e2e8f0; border-radius: 6px; font-weight: 600;">
                            <?php echo e($kadaluarsa->currentPage()); ?> / <?php echo e($kadaluarsa->lastPage()); ?>

                        </span>

                        <?php if($kadaluarsa->hasMorePages()): ?>
                            <a href="<?php echo e($kadaluarsa->nextPageUrl()); ?>" style="padding: 4px 8px; background: #ffffff; color: #2563eb; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; font-weight: 600;">Next &rarr;</a>
                        <?php else: ?>
                            <span style="padding: 4px 8px; background: #f1f5f9; color: #cbd5e1; border-radius: 6px; cursor: not-allowed; font-weight: 600;">Next &rarr;</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    
    <div class="dbg-row dbg-row-2 dbg-row-chart">

        <!-- CARD LEFT: Top 5 Barang Keluar -->
        <div class="dbg-card dbg-chart-card">
            <div class="dbg-chart-head">
                <div class="dbg-card-title">Top 5 Barang Keluar</div>
            </div>
            <div class="dbg-card-sub dbg-chart-sub">Unit keluar terbanyak &bull; <?php echo e($tglDari); ?> s/d <?php echo e($tglSampai); ?></div>

            <?php if(!empty($topKeluar) && count($topKeluar) > 0): ?>
                <?php $barangTeratas = collect($topKeluar)->first(); ?>
                <div class="dbg-chart-box">
                    <canvas id="topKeluarChart"></canvas>
                </div>
                <div class="dbg-chart-foot">
                    <strong>Terbanyak Keluar:</strong> <?php echo e($barangTeratas->nama_barang); ?>

                    (<strong><?php echo e(number_format($barangTeratas->total, 0, ',', '.')); ?> unit</strong> dalam <?php echo e(number_format($barangTeratas->frekuensi, 0, ',', '.')); ?> transaksi)
                </div>
            <?php else: ?>
                <div class="dbg-empty dbg-chart-empty">
                    <span class="dbg-empty-icon">📦</span>
                    Belum ada data barang keluar pada periode ini.
                </div>
            <?php endif; ?>
        </div>

        <!-- CARD RIGHT: Top Pemasok -->
        <div class="dbg-card dbg-chart-card">
            <div class="dbg-chart-head">
                <div class="dbg-card-title">Top Pemasok</div>
                <a href="<?php echo e(route('pemasok.detail-pasokan', ['date_from' => $dateFrom->format('Y-m-d'), 'date_to' => $dateTo->format('Y-m-d')])); ?>"
                   class="dbg-btn-outline dbg-btn-ikon" data-tooltip="Detail Pemasok" aria-label="Detail Pemasok">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                </a>
            </div>
            <div class="dbg-card-sub dbg-chart-sub">Proporsi nilai pasokan (Rp) &bull; <?php echo e($tglDari); ?> s/d <?php echo e($tglSampai); ?></div>

            <?php if(!empty($topPemasok) && count($topPemasok) > 0): ?>
                <?php
                    $totalSemuaPasokan = collect($topPemasok)->sum(function($item) {
                        return is_array($item) ? ($item['total_pasokan'] ?? $item['total_jumlah'] ?? 0) : ($item->total_pasokan ?? $item->total_jumlah ?? 0);
                    });
                    $pemasokUtama = collect($topPemasok)->first();
                    $pasokanUtama = is_array($pemasokUtama) ? ($pemasokUtama['total_pasokan'] ?? $pemasokUtama['total_jumlah'] ?? 0) : ($pemasokUtama->total_pasokan ?? $pemasokUtama->total_jumlah ?? 0);
                    $namaPemasokUtama = is_array($pemasokUtama) ? ($pemasokUtama['nama_pemasok'] ?? 'Unknown') : ($pemasokUtama->nama_pemasok ?? 'Unknown');
                    $persenUtama = $totalSemuaPasokan > 0 ? number_format(($pasokanUtama / $totalSemuaPasokan) * 100, 1, ',', '.') : 0;
                    $transaksiUtama = (int) (is_array($pemasokUtama) ? ($pemasokUtama['total_transaksi'] ?? 0) : ($pemasokUtama->total_transaksi ?? 0));
                ?>
                <div class="dbg-chart-box">
                    <canvas id="pemasokChart"></canvas>
                </div>
                <div class="dbg-chart-foot" title="<?php echo e($persenUtama); ?>% dari total nilai pasokan periode ini">
                    <strong>Pemasok Utama:</strong> <?php echo e($namaPemasokUtama); ?>

                    (<strong>Rp <?php echo e(number_format($pasokanUtama, 0, ',', '.')); ?></strong> &middot; <?php echo e($persenUtama); ?>% &middot; <?php echo e(number_format($transaksiUtama, 0, ',', '.')); ?> transaksi)
                </div>
            <?php else: ?>
                <div class="dbg-empty dbg-chart-empty">
                    <span class="dbg-empty-icon">🚚</span>
                    Tidak ada pasokan barang pada periode ini.
                </div>
            <?php endif; ?>
        </div>
    </div>

    
    <div class="dbg-row">
        <div class="dbg-card">
            <div class="dbg-card-header">
                <div>
                    <div class="dbg-card-title" style="display:flex; align-items:center; gap:8px;">
                        Idle Stock (Analisis FSN)
                        
                        <button type="button" class="fsn-info-btn" onclick="bukaInfoFsn()" title="Penjelasan Analisis FSN" aria-label="Penjelasan Analisis FSN">i</button>
                    </div>
                    <div class="dbg-card-sub">
                        Periode <?php echo e(\App\Http\Controllers\DashboardGudangController::FSN_PERIODE_HARI); ?> hari:
                        <?php echo e($periodeFsn[0]->translatedFormat('j M Y')); ?> &ndash; <?php echo e($periodeFsn[1]->translatedFormat('j M Y')); ?>

                    </div>
                </div>
                
                <div style="display:flex; gap:8px; align-items:center; flex-wrap: wrap;">
                    <form method="GET" action="<?php echo e(url()->current()); ?>" style="margin: 0;">
                        <?php $__currentLoopData = request()->query(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if(!in_array($key, ['idle_sort', 'idle_fsn', 'idle_page']) && is_string($value)): ?>
                                <input type="hidden" name="<?php echo e($key); ?>" value="<?php echo e($value); ?>">
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        
                        <?php $idleFsn = in_array(request('idle_fsn'), ['non', 'slow', 'fast'], true) ? request('idle_fsn') : 'semua'; ?>
                        <select name="idle_fsn" onchange="this.form.submit()" class="dbg-select">
                            <option value="semua" <?php echo e($idleFsn === 'semua' ? 'selected' : ''); ?>>Semua Kategori</option>
                            <option value="non" <?php echo e($idleFsn === 'non' ? 'selected' : ''); ?>>Non-Moving (Idle)</option>
                            <option value="slow" <?php echo e($idleFsn === 'slow' ? 'selected' : ''); ?>>Slow-Moving</option>
                            <option value="fast" <?php echo e($idleFsn === 'fast' ? 'selected' : ''); ?>>Fast-Moving</option>
                        </select>
                    </form>

                    <a href="<?php echo e(route('idle-stock.export-pdf', array_merge(request()->except(['idle_sort', 'idle_page']), ['idle_fsn' => $idleFsn, 'date_from' => $dateFrom->format('Y-m-d'), 'date_to' => $dateTo->format('Y-m-d')]))); ?>" target="_blank" class="dbg-btn-outline">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg> Export PDF
                    </a>               
                </div>
            </div>

            <!-- DESKTOP TABLE -->
            <div class="desktop-table">
                <table class="table" style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="border-bottom: 1px solid #e2e8f0; color: #64748b; text-align: left;">
                            <th style="padding: 10px 8px; width: 35px; text-align: center;">No</th>
                            <th style="padding: 10px 8px;">Nama Barang</th>
                            <th style="padding: 10px 8px; text-align: center;">Stok</th>
                            <th style="padding: 10px 8px; text-align: center;">Terakhir Keluar</th>
                            <th style="padding: 10px 8px; text-align: center;">Tidak Bergerak</th>
                            <th style="padding: 10px 8px; text-align: center;">TOR (<?php echo e(\App\Http\Controllers\DashboardGudangController::FSN_PERIODE_HARI); ?> hari)</th>
                            <th style="padding: 10px 8px; text-align: center;">Kategori FSN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $idleStock; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 10px 8px; color: #94a3b8; text-align: center; font-weight: 600;">
                                <?php echo e($idleStock->firstItem() + $index); ?>

                            </td>
                            <td style="padding: 10px 8px; font-weight: 600; color: #1e293b;">
                                <?php echo e($item['nama_barang'] ?? '-'); ?>

                                <?php if(!empty($item['kode_barang'])): ?>
                                    <div style="font-size: 11px; color: #94a3b8; font-weight: normal;">Kode: <?php echo e($item['kode_barang']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 10px 8px; text-align: center; font-weight: 700;">
                                <?php echo e(number_format($item['stok'] ?? 0, 0, ',', '.')); ?>

                            </td>
                            <td style="padding: 10px 8px; text-align: center; color: #64748b;">
                                <?php echo e($item['terakhir_bergerak'] ?? '-'); ?>

                            </td>
                            <td style="padding: 10px 8px; text-align: center; color: #1e293b; font-weight: 700;">
                                <?php echo e(number_format($item['hari_idle_num'] ?? 0, 0, ',', '.')); ?> hari
                            </td>
                            <td style="padding: 10px 8px; text-align: center; color: #1e293b;" title="Pemakaian <?php echo e(number_format($item['keluar_periode'] ?? 0, 0, ',', '.')); ?> &divide; rata-rata persediaan <?php echo e(number_format($item['rata_persediaan'] ?? 0, 1, ',', '.')); ?>">
                                <?php echo e(number_format($item['tor'] ?? 0, 2, ',', '.')); ?>

                            </td>
                            <td style="padding: 10px 8px; text-align: center;">
                                <?php
                                    $fsnWarna = ['success' => ['#10b981', '#ecfdf5'], 'warning' => ['#f59e0b', '#fffbe2'], 'danger' => ['#ef4444', '#fef2f2']];
                                    [$dotColor, $bgColor] = $fsnWarna[$item['badge_color'] ?? 'danger'] ?? $fsnWarna['danger'];
                                ?>
                                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; background: <?php echo e($bgColor); ?>; color: #334155;">
                                    <span style="width: 8px; height: 8px; border-radius: 50%; background-color: <?php echo e($dotColor); ?>; display: inline-block;"></span>
                                    <?php echo e($item['kategori_fsn'] ?? '-'); ?>

                                </span>
                            </td>
                        </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #94a3b8; padding: 20px;">
                                Tidak ada barang pada kategori ini.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- MOBILE CARD FORMAT -->
            <div class="m-card-list">
                <?php $__empty_1 = true; $__currentLoopData = $idleStock; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $fsnWarna = ['success' => ['#10b981', '#ecfdf5'], 'warning' => ['#f59e0b', '#fffbe2'], 'danger' => ['#ef4444', '#fef2f2']];
                        [$dotColor, $bgColor] = $fsnWarna[$item['badge_color'] ?? 'danger'] ?? $fsnWarna['danger'];
                        $statusText = $item['kategori_fsn'] ?? '-';
                    ?>
                    <div class="m-card-item">
                        <div class="m-card-head">
                            <div>
                                <strong style="color: #1e293b; font-size: 13px;"><?php echo e($idleStock->firstItem() + $index); ?>. <?php echo e($item['nama_barang'] ?? '-'); ?></strong>
                                <?php if(!empty($item['kode_barang'])): ?>
                                    <div style="font-size: 11px; color: #94a3b8;">Kode: <?php echo e($item['kode_barang']); ?></div>
                                <?php endif; ?>
                            </div>
                            <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; background: <?php echo e($bgColor); ?>; color: #334155;">
                                <span style="width: 6px; height: 6px; border-radius: 50%; background-color: <?php echo e($dotColor); ?>;"></span>
                                <?php echo e($statusText); ?>

                            </span>
                        </div>
                        <div class="m-card-body">
                            <div style="display: flex; justify-content: space-between;">
                                <span>Stok Tersedia: <strong><?php echo e(number_format($item['stok'] ?? 0, 0, ',', '.')); ?></strong></span>
                                <span>Lama Idle: <strong style="color: #1e293b;"><?php echo e(number_format($item['hari_idle_num'] ?? 0, 0, ',', '.')); ?> hari</strong></span>
                            </div>
                            <div>Terakhir Keluar: <strong><?php echo e($item['terakhir_bergerak'] ?? '-'); ?></strong></div>
                            <div>TOR (<?php echo e(\App\Http\Controllers\DashboardGudangController::FSN_PERIODE_HARI); ?> hari): <strong><?php echo e(number_format($item['tor'] ?? 0, 2, ',', '.')); ?></strong></div>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div style="text-align: center; padding: 16px; color: #94a3b8; font-size: 12px;">Tidak ada barang pada kategori ini.</div>
                <?php endif; ?>
            </div>

            <?php if($idleStock->hasPages()): ?>
                <div class="m-pagination-box">
                    <div>
                        Menampilkan <b><?php echo e($idleStock->firstItem()); ?></b> - <b><?php echo e($idleStock->lastItem()); ?></b> dari <b><?php echo e(number_format($idleStock->total(), 0, ',', '.')); ?></b>
                    </div>
                    <div style="display: flex; gap: 6px; align-items: center;">
                        <?php if($idleStock->onFirstPage()): ?>
                            <span style="padding: 5px 10px; background: #f1f5f9; color: #cbd5e1; border-radius: 6px; cursor: not-allowed; font-weight: 600;">&larr; Prev</span>
                        <?php else: ?>
                            <a href="<?php echo e($idleStock->appends(request()->query())->previousPageUrl()); ?>" style="padding: 5px 10px; background: #ffffff; color: #2563eb; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; font-weight: 600;">&larr; Prev</a>
                        <?php endif; ?>

                        <span style="padding: 5px 10px; background: #f8fafc; color: #334155; border: 1px solid #e2e8f0; border-radius: 6px; font-weight: 600;">
                            <?php echo e($idleStock->currentPage()); ?> / <?php echo e($idleStock->lastPage()); ?>

                        </span>

                        <?php if($idleStock->hasMorePages()): ?>
                            <a href="<?php echo e($idleStock->appends(request()->query())->nextPageUrl()); ?>" style="padding: 5px 10px; background: #ffffff; color: #2563eb; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; font-weight: 600;">Next &rarr;</a>
                        <?php else: ?>
                            <span style="padding: 5px 10px; background: #f1f5f9; color: #cbd5e1; border-radius: 6px; cursor: not-allowed; font-weight: 600;">Next &rarr;</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>


<?php
    $fsnHari = \App\Http\Controllers\DashboardGudangController::FSN_PERIODE_HARI;
    $fsnFast = \App\Http\Controllers\DashboardGudangController::FSN_TOR_FAST;
    $fsnSlow = \App\Http\Controllers\DashboardGudangController::FSN_TOR_SLOW;
?>
<div class="fsn-modal-overlay" id="fsnModal" onclick="if (event.target === this) tutupInfoFsn()">
    <div class="fsn-modal" role="dialog" aria-modal="true" aria-labelledby="fsnModalJudul">
        <div class="fsn-modal-head">
            <h3 id="fsnModalJudul">Arti Analisis FSN di Tabel Ini</h3>
            <button type="button" class="fsn-modal-close" onclick="tutupInfoFsn()" aria-label="Tutup">&times;</button>
        </div>
        <div class="fsn-modal-body">
            <p>
                Tabel ini mengelompokkan barang berdasarkan seberapa cepat barang itu terpakai
                dalam <strong><?php echo e($fsnHari); ?> hari terakhir</strong>
                (<?php echo e($periodeFsn[0]->translatedFormat('j F Y')); ?> s/d <?php echo e($periodeFsn[1]->translatedFormat('j F Y')); ?>).
                Ukurannya adalah <strong>TOR</strong> (<em>Turn Over Ratio</em>), yaitu berapa kali stok rata-rata "habis berputar" dalam periode itu.
            </p>
            <div class="fsn-modal-rumus">
                <strong>Rata-rata persediaan</strong> = (stok awal periode + stok akhir) &divide; 2<br>
                <strong>TOR</strong> = pemakaian &divide; rata-rata persediaan<br>
                <span style="color:#8a8f9c;">Pemakaian = barang keluar selain Penghapusan &amp; Retur.</span>
            </div>
            <div class="fsn-modal-item">
                <span class="fsn-modal-warna" style="background:#10b981;"></span>
                <div><strong>Fast-Moving</strong> &mdash; TOR lebih dari <?php echo e($fsnFast); ?>. Barang cepat terpakai, pastikan stoknya tidak sampai habis.</div>
            </div>
            <div class="fsn-modal-item">
                <span class="fsn-modal-warna" style="background:#f59e0b;"></span>
                <div><strong>Slow-Moving</strong> &mdash; TOR antara <?php echo e($fsnSlow); ?> sampai <?php echo e($fsnFast); ?>. Barang tetap terpakai tapi lambat, jangan beli terlalu banyak.</div>
            </div>
            <div class="fsn-modal-item">
                <span class="fsn-modal-warna" style="background:#ef4444;"></span>
                <div><strong>Non-Moving (Idle)</strong> &mdash; TOR kurang dari <?php echo e($fsnSlow); ?>. Barang hampir tidak terpakai dan stoknya diam; pertimbangkan berhenti membeli, promosi, atau cek kadaluarsanya.</div>
            </div>
            <div class="fsn-modal-item">
                <span class="fsn-modal-warna" style="background:#e2e8f0;"></span>
                <div><strong>Tidak Bergerak</strong> &mdash; jumlah hari sejak barang terakhir keluar (pemakaian). Hanya informasi, tidak menentukan kategori.</div>
            </div>
            <div class="fsn-modal-catatan">
                Batas TOR (<?php echo e($fsnFast); ?> dan <?php echo e($fsnSlow); ?>) mengacu pada literatur analisis FSN; periode <?php echo e($fsnHari); ?> hari ditetapkan berdasarkan wawancara dengan pelaku UMKM.
            </div>
        </div>
    </div>
</div>
<script>
  function bukaInfoFsn()  { document.getElementById('fsnModal').classList.add('tampil'); }
  function tutupInfoFsn() { document.getElementById('fsnModal').classList.remove('tampil'); }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutupInfoFsn(); });
</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script> 

<script>
  // ===== Tetap di posisi scroll yang sama saat reload / paginasi / filter =====
  (function () {
    const KEY  = 'dashboardGudang.scroll';
    const path = window.location.pathname;
    try {
      if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
      const saved = JSON.parse(sessionStorage.getItem(KEY) || 'null');
      const nav = performance.getEntriesByType('navigation')[0];
      const navType = nav ? nav.type : '';
      const dariHalamanIni = document.referrer && new URL(document.referrer).pathname === path;

      // Hanya dipulihkan jika reload, tombol Back, atau pindah dari dashboard itu sendiri
      // (klik menu Dashboard dari halaman lain tetap mulai dari atas)
      if (saved && saved.path === path && (navType === 'reload' || navType === 'back_forward' || dariHalamanIni)) {
        const pulihkan = () => window.scrollTo(0, saved.y);
        document.addEventListener('DOMContentLoaded', pulihkan);
        window.addEventListener('load', pulihkan);
      }
    } catch (e) { /* sessionStorage tidak tersedia: abaikan */ }

    window.addEventListener('beforeunload', function () {
      try { sessionStorage.setItem(KEY, JSON.stringify({ path: path, y: window.scrollY })); } catch (e) {}
    });
  })();

  let chartTrenInstance = null;
  let chartTopKeluarInstance = null;
  let chartPemasokInstance = null;

  // FUNCTION LOGIKA POPOVER FILTER TANGGAL
  const popover = document.getElementById('popoverDatePicker');
  const btnToggle = document.getElementById('btnTogglePopover');
  const boxCustom = document.getElementById('boxCustomRange');

  if (btnToggle) {
    btnToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      popover.classList.toggle('show');
    });
  }

  document.addEventListener('click', function (e) {
    const wrapper = document.getElementById('datePickerWrapper');
    if (wrapper && !wrapper.contains(e.target) && popover) {
      closePopover();
    }
  });

  function closePopover() { if(popover) popover.classList.remove('show'); }

  // DB-03: validasi rentang tanggal di sisi browser
  (function () {
    const inputFrom = document.getElementById('input_date_from');
    const inputTo   = document.getElementById('input_date_to');
    const formTgl   = document.getElementById('dateFilterForm');
    const pesan     = document.getElementById('dateError');
    if (!inputFrom || !inputTo || !formTgl) return;

    const cek = (saatSubmit) => {
      // Kalender "Sampai" tidak bisa memilih sebelum "Dari", dan sebaliknya
      inputTo.min   = inputFrom.value || '';
      inputFrom.max = inputTo.value || '';

      let teks = '';
      if (saatSubmit && (!inputFrom.value || !inputTo.value)) {
        teks = 'Tanggal "Dari" dan "Sampai" wajib diisi.';
      } else if (inputFrom.value && inputTo.value && inputFrom.value > inputTo.value) {
        teks = 'Tanggal "Dari" tidak boleh lebih besar dari tanggal "Sampai".';
      }
      pesan.textContent = teks;
      pesan.classList.toggle('show', teks !== '');
      return teks === '';
    };

    inputFrom.addEventListener('change', () => cek(false));
    inputTo.addEventListener('change', () => cek(false));
    formTgl.addEventListener('submit', function (e) {
      if (!cek(true)) e.preventDefault();
    });
  })();
  function toggleCustomRange() { if(boxCustom) boxCustom.style.display = 'flex'; }

  function selectPreset(type, customFrom = '', customTo = '') {
    const formatDate = (d) => {
      const year = d.getFullYear();
      const month = String(d.getMonth() + 1).padStart(2, '0');
      const day = String(d.getDate()).padStart(2, '0');
      return `${year}-${month}-${day}`;
    };

    let from = ''; let to = ''; const now = new Date();

    if (type === 'today') { 
      from = formatDate(now); 
      to = formatDate(now); 
    }
    else if (type === 'last_30') {
      const start = new Date(now); start.setDate(now.getDate() - 29);
      from = formatDate(start);
      to = formatDate(now);
    }
    else if (type === 'this_month') {
      const year = now.getFullYear(); const month = String(now.getMonth() + 1).padStart(2, '0');
      from = `${year}-${month}-01`;
      const lastDayObj = new Date(year, now.getMonth() + 1, 0);
      to = `${year}-${month}-${String(lastDayObj.getDate()).padStart(2, '0')}`;
    } 
    else if (type === 'last_data') { 
      from = customFrom; 
      to = customTo; 
    }

    document.getElementById('input_date_from').value = from;
    document.getElementById('input_date_to').value = to;
    document.getElementById('dateFilterForm').submit();
  }

  function renderDashboardCharts() {
    const isMobile = window.innerWidth <= 768;
    
    // 1. Chart Tren Transaksi
    const trenCanvas = document.getElementById('trenChart');
    if (trenCanvas) {
      if (chartTrenInstance) chartTrenInstance.destroy();
      const trenData = <?php echo json_encode($trenTransaksi ?? [], 15, 512) ?>;
      chartTrenInstance = new Chart(trenCanvas, {
        type: 'line',
        data: {
          labels: trenData.map(d => d.label),
          datasets: [
            { label: 'Transaksi Masuk', data: trenData.map(d => d.masuk), borderColor: '#2e9e5b', backgroundColor: '#2e9e5b', tension: .3, pointRadius: 3 },
            { label: 'Transaksi Keluar', data: trenData.map(d => d.keluar), borderColor: '#d64545', backgroundColor: '#d64545', tension: .3, pointRadius: 3 }
          ]
        },
        options: { 
          responsive: true, maintainAspectRatio: false,
          plugins: {
            datalabels: { display: false },
            tooltip: { callbacks: { label: (ctx) => ` ${ctx.dataset.label}: ${Number(ctx.raw).toLocaleString('id-ID')} transaksi` } }
          },
          scales: {
            x: { ticks: { autoSkip: true, maxTicksLimit: isMobile ? 4 : 8, maxRotation: 0 } },
            y: { beginAtZero: true, min: 0, ticks: { precision: 0, callback: (v) => Number(v).toLocaleString('id-ID') } }
          }
        }
      });
    }

    // 2. Chart Top Keluar
    const topKeluarCanvas = document.getElementById('topKeluarChart');
    if (topKeluarCanvas) {
      if (chartTopKeluarInstance) chartTopKeluarInstance.destroy();
      const topKeluarData = <?php echo json_encode($topKeluar ?? [], 15, 512) ?>;
      chartTopKeluarInstance = new Chart(topKeluarCanvas, {
        type: 'bar',
        data: {
          labels: topKeluarData.map(b => b.nama_barang),
          datasets: [{
            label: 'Total Barang Keluar',
            data: topKeluarData.map(b => b.total ?? 0),
            backgroundColor: '#f97316', borderRadius: 4 
          }]
        },
        options: { 
          indexAxis: 'y', responsive: true, maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            datalabels: { display: false },
            tooltip: { callbacks: { label: (ctx) => ` ${Number(ctx.raw).toLocaleString('id-ID')} unit` } }
          },
          scales: {
            x: {
              beginAtZero: true,
              ticks: {
                precision: 0, maxTicksLimit: 6, maxRotation: 0,
                callback: (v) => Number(v).toLocaleString('id-ID')
              }
            }
          }
        }
      });
    }

    // 3. Chart Top Pemasok
    const pemasokCanvas = document.getElementById('pemasokChart');
    if (pemasokCanvas) {
      if (chartPemasokInstance) chartPemasokInstance.destroy();
      const pemasokData = <?php echo json_encode($topPemasok ?? [], 15, 512) ?>;
      const totals = pemasokData.map(s => Number(s.total_pasokan ?? s.total_jumlah ?? s.jumlah ?? 0));
      const totalSemua = totals.reduce((a, b) => a + b, 0);

      chartPemasokInstance = new Chart(pemasokCanvas, {
        type: 'doughnut',
        plugins: typeof ChartDataLabels !== 'undefined' ? [ChartDataLabels] : [], 
        data: {
          labels: pemasokData.map(s => s.nama_pemasok ?? s.nama ?? 'Unknown'),
          datasets: [{
            data: totals,
            backgroundColor: ['#f97316', '#2563eb', '#16a34a', '#eab308', '#a855f7', '#94a3b8'] // abu-abu = Lainnya
          }]
        },
        options: { 
          responsive: true, maintainAspectRatio: false, 
          plugins: { 
            legend: {
              position: 'bottom',
              // title kosong = jarak antara donut dan legend; padding label kecil = legend rapat ke bawah
              title: { display: true, text: '', padding: { top: 14, bottom: 0 }, font: { size: 1 } },
              labels: { boxWidth: 10, padding: 4, font: { size: 11 } }
            },
            tooltip: {
              callbacks: {
                label: function(context) {
                  const val = context.raw || 0;
                  const pct = totalSemua > 0 ? ((val / totalSemua) * 100).toFixed(1) : 0;
                  const trx = Number(pemasokData[context.dataIndex]?.total_transaksi ?? 0);
                  return ` ${context.label}: Rp ${Number(val).toLocaleString('id-ID')} (${Number(pct).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })}%) · ${trx.toLocaleString('id-ID')} transaksi`;
                }
              }
            },
            datalabels: {
              color: '#ffffff',
              font: { weight: 'bold', size: 10 },
              formatter: (value) => {
                if (totalSemua === 0) return '';
                const pct = (value * 100 / totalSemua).toFixed(1);
                return pct > 3 ? Number(pct).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + '%' : ''; 
              }
            }
          } 
        }
      });
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    renderDashboardCharts();

    // 4. Filter Interaktif Prioritas Tindakan
    const filterPrioSelect = document.getElementById('filterStatusPrio');
    if (filterPrioSelect) {
      filterPrioSelect.addEventListener('change', function () {
        const selectedStatus = this.value.toLowerCase();
        let url = new URL(window.location.href);

        if (selectedStatus && selectedStatus !== 'semua') {
          url.searchParams.set('filter_status', selectedStatus);
        } else {
          url.searchParams.delete('filter_status');
        }

        url.searchParams.delete('prio_page');
        window.location.href = url.toString();
      });
    }
  });

  // Handler khusus tombol Back Browser
  window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
      renderDashboardCharts();
    }
  });
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/vol10_1/infinityfree.com/if0_42591371/htdocs/resources/views/dashboard/gudang.blade.php ENDPATH**/ ?>