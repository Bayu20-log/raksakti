<?php $__env->startSection('content'); ?>


<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
<style>
    .select2-container--bootstrap-5 .select2-selection {
        background-color: #f8fafc;
        border: 1px solid #dee2e6;
        padding: 0.375rem 0.75rem;
        min-height: 38px;
    }
</style>

<style>
    .btn-orange { background-color: #f97316; color: #fff; border: none; transition: 0.3s; }
    .btn-orange:hover { background-color: #ea580c; color: #fff; }
    .form-label { font-weight: 500; color: #4b5563; }
    .readonly-bg { background-color: #e2e8f0 !important; cursor: not-allowed; }
    .prefill-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; border-radius: 8px; padding: 10px 14px; font-size: 13px; }
</style>

<div class="container mt-2 mb-5">
    <h3 class="fw-bold mb-4" style="color: #374151;">Tambah Barang Keluar</h3>

    <?php if(session('error')): ?>
        <div class="alert alert-danger"><?php echo e(session('error')); ?></div>
    <?php elseif(session('success')): ?>
        <div class="alert alert-success"><?php echo e(session('success')); ?></div>
    <?php endif; ?>

    
    <?php if($errors->any()): ?>
        <div class="alert alert-danger">
            <strong>Data belum bisa disimpan:</strong>
            <ul class="mb-0 mt-1">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pesan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($pesan); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    
    <?php if(in_array(request('catatan'), ['Penghapusan', 'Retur'])): ?>
        <div class="prefill-info mb-3">
            ℹ️ Form diisi otomatis dari tabel <b>Sudah Kadaluarsa</b> di dashboard
            (<?php echo e(request('catatan') === 'Retur' ? 'retur ke pemasok' : 'pemusnahan barang'); ?>).
            Periksa kembali isiannya sebelum menyimpan.
        </div>
    <?php endif; ?>

    
    <form action="<?php echo e(route('barang-keluar.store')); ?>" method="POST" id="barangKeluarForm" onsubmit="confirmSimpan(event)" novalidate>
        <?php echo csrf_field(); ?>
        <div class="row g-4 form-grid-row">

            <!-- KOLOM KIRI (Informasi Barang & Stok) -->
            <div class="col-md-6">
                <div class="mb-4">
                    <label for="kode_lokasi_kondisi" class="form-label">Pilih Barang (Kode - Lokasi - Kondisi) <span class="text-danger">*</span></label>
                    <select name="kode_lokasi_kondisi" id="kode_lokasi_kondisi" class="form-select bg-light <?php $__errorArgs = ['kode_lokasi_kondisi'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                        <option value="" disabled selected>-- Pilih Barang yang Tersedia --</option>
                    </select>
                    <?php $__errorArgs = ['kode_lokasi_kondisi'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="text-danger mt-1" style="font-size: 0.85em;"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <!-- Input Hidden untuk dikirim ke Backend -->
                <input type="hidden" name="kode_barang" id="kode_barang">
                <input type="hidden" name="id_lokasi" id="id_lokasi">
                <input type="hidden" name="id_kondisi" id="id_kondisi">

                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label class="form-label">Nama Barang</label>
                        <input type="text" id="nama_barang" class="form-control readonly-bg" readonly>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Satuan</label>
                        <input type="text" id="satuan" class="form-control readonly-bg" readonly>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="stok_tersedia" class="form-label">Stok Tersedia</label>
                        <input type="number" class="form-control readonly-bg" id="stok_tersedia" readonly value="0">
                        
                        <div id="stok_keterangan" class="text-muted mt-1" style="font-size: 0.8em;"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="harga_dasar" class="form-label">Harga Rata-Rata <small class="text-muted fw-normal">(Dari Beli)</small></label>
                        <input type="number" id="harga_dasar" class="form-control readonly-bg" readonly value="0">
                    </div>
                </div>

                
                <style>
                    .fefo-kotak { border-radius: 8px; padding: 10px 14px; border: 1px solid; margin-bottom: .75rem; font-size: 13px; line-height: 1.5; }
                    .fefo-kotak-merah  { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
                    .fefo-kotak-kuning { background: #fffbeb; border-color: #fde68a; color: #92400e; }
                </style>
                <div id="info_fefo_status" style="display: none;"></div>
                
                <style>
                    /* [Tambahan FEFO penuh] Gaya ringkasan batch: judul + 3 kartu angka (seperti "Seberapa Akurat Prediksi Ini?") */
                    .fefo-judul { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(15, 23, 42, .08); padding: 10px 14px;
                                  font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 10px; }
                    .fefo-judul::before { content: ''; width: 4px; height: 20px; background: #f97316; border-radius: 2px; flex-shrink: 0; }
                    button.fefo-judul { width: 100%; border: 0; text-align: left; cursor: pointer; font-size: inherit; }
                    .fefo-panah { margin-left: auto; color: #94a3b8; font-size: 12px; transition: transform .2s; }
                    .fefo-panah.terbuka { transform: rotate(180deg); }
                    .fefo-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 10px; }
                    @media (max-width: 576px) { .fefo-grid { grid-template-columns: 1fr; } }
                    .fefo-kartu { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(15, 23, 42, .08);
                                  border-bottom: 3px solid #f97316; padding: 10px 8px; text-align: center; }
                    .fefo-label { font-size: 11px; color: #94a3b8; text-transform: uppercase; letter-spacing: .3px; }
                    .fefo-angka { font-size: 18px; font-weight: 800; color: #1e293b; margin-top: 2px; line-height: 1.25; }
                    .fefo-link { color: #f97316; font-weight: 600; font-size: 12.5px; background: none; border: 0; padding: 0; margin-top: 8px; cursor: pointer; }
                    .fefo-link:hover { text-decoration: underline; }
                    /* Kartu per batch: garis kiri + latar sesuai status. Tanpa badge kapsul, semua berupa
                       teks biasa supaya selalu sejajar, apa pun font aplikasinya. */
                    .fefo-batch { border: 1px solid #e2e8f0; border-left: 4px solid; border-radius: 8px; padding: 8px 12px; margin-top: 6px; }
                    .fefo-batch-pudar { opacity: .65; }
                    .fefo-batch-atas { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; }
                    .fefo-batch-judul { font-weight: 700; color: #1e293b; font-size: 13px; }
                    .fefo-batch-ambil { font-weight: 700; color: #ea580c; font-size: 13px; white-space: nowrap; }
                    .fefo-batch-tidak { color: #94a3b8; font-size: 12px; white-space: nowrap; }
                    .fefo-batch-bawah { color: #64748b; font-size: 12px; margin-top: 2px; }
                    .fefo-batch-status { font-weight: 700; }
                </style>
                <div id="info_batch" class="mb-3" style="display: none; font-size: 13px;"></div>
            </div>

            <!-- KOLOM KANAN (Formulir Pengeluaran) -->
            <div class="col-md-6">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="jumlah_keluar" class="form-label">Jumlah Keluar <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah_keluar" id="jumlah_keluar" class="form-control bg-light" placeholder="0" min="1" step="1" inputmode="numeric" pattern="[0-9]*" value="<?php echo e(old('jumlah_keluar')); ?>" required>
                        <div id="jumlah_warning" class="text-danger mt-1 fw-medium" style="font-size: 0.85em;"></div>
                        
                        <div id="jumlah_fefo_warning" class="text-danger mt-1 fw-medium" style="font-size: 0.85em; display: none;"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="harga_jual" class="form-label">Harga Jual / Unit <span class="text-danger">*</span></label>
                        <input type="number" name="harga_jual" id="harga_jual" class="form-control bg-light <?php $__errorArgs = ['harga_jual'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="Rp" min="1" value="<?php echo e(old('harga_jual')); ?>" required>
                        <div id="harga_warning" class="text-danger mt-1 fw-medium" style="font-size: 0.85em;"><?php $__errorArgs = ['harga_jual'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><?php echo e($message); ?><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="total_harga" class="form-label">Total Harga Jual</label>
                    <input type="number" class="form-control readonly-bg" id="total_harga" readonly value="0">
                </div>

                <div class="mb-3">
                    <label for="catatan" class="form-label">Catatan Pengeluaran <span class="text-danger">*</span></label>
                    <select name="catatan" id="catatan" class="form-select bg-light" required>
                        <option value="" disabled <?php echo e(old('catatan') ? '' : 'selected'); ?>>-- Pilih Tujuan --</option>
                        <?php $__currentLoopData = ['Penerimaan Penjualan', 'Penghapusan', 'Retur']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $opsiCatatan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($opsiCatatan); ?>" <?php echo e(old('catatan') === $opsiCatatan ? 'selected' : ''); ?>><?php echo e($opsiCatatan); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="penerima" class="form-label">Penerima <span class="text-danger">*</span></label>
                        <input type="text" name="penerima" id="penerima" class="form-control bg-light <?php $__errorArgs = ['penerima'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="Nama penerima" value="<?php echo e(old('penerima')); ?>" required>
                        <?php $__errorArgs = ['penerima'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="text-danger mt-1" style="font-size: 0.85em;"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="lokasi_tujuan" class="form-label">Lokasi Tujuan <span class="text-danger">*</span></label>
                        <input type="text" name="lokasi_tujuan" id="lokasi_tujuan" class="form-control bg-light <?php $__errorArgs = ['lokasi_tujuan'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="Gudang/Toko tujuan" value="<?php echo e(old('lokasi_tujuan')); ?>" required>
                        <?php $__errorArgs = ['lokasi_tujuan'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="text-danger mt-1" style="font-size: 0.85em;"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                </div>
            </div>
        </div>

        
        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top form-btn-row">
            <a href="<?php echo e(route('barang-keluar.index')); ?>" class="btn btn-outline-secondary px-4 fw-medium">Batal</a>
            <button type="submit" class="btn btn-orange px-5 fw-bold" id="submitBtn"><i class="bi bi-box-arrow-up me-2"></i>Simpan</button>
        </div>
    </form>
</div>

<!-- ============================================== -->
<!-- SCRIPT PENGAMBILAN DATA STOK & KONFIRMASI -->
<!-- ============================================== -->

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
// Helper membersihkan angka
function num(val) {
  if (val == null) return 0;
  const n = parseFloat(String(val).replace(/[^\d.-]/g, ''));
  return isNaN(n) ? 0 : n;
}

// Ambil harga dari response JSON
function pickHarga(obj) {
  if (!obj || typeof obj !== 'object') return 0;
  if (obj.harga_dasar != null) return num(obj.harga_dasar);
  if (obj.harga != null) return num(obj.harga);
  if (obj.harga_satuan != null) return num(obj.harga_satuan);
  if (obj.item && obj.item.harga_dasar != null) return num(obj.item.harga_dasar);
  return 0;
}

// Load opsi barang ke dalam dropdown & OTOMATIS PILIH DARI URL
// (dipakai tombol "Keluar" di Segera Kadaluarsa dan "Musnahkan"/"Retur" di Sudah Kadaluarsa)
async function loadPilihanBarang() {
  const res = await fetch("<?php echo e(route('barang-keluar.pilihan-barang')); ?>");
  const data = await res.json();
  const select = document.getElementById("kode_lokasi_kondisi");

  // Baca parameter dari URL (misal: ?kode_barang=36&id_lokasi=1&id_kondisi=1)
  const urlParams    = new URLSearchParams(window.location.search);
  const paramKode    = urlParams.get('kode_barang');
  const paramLokasi  = urlParams.get('id_lokasi');
  const paramKondisi = urlParams.get('id_kondisi');

  let exactMatchValue = "";
  let fallbackMatchValue = "";

  data.forEach(item => {
    const opt = document.createElement("option");
    const val = `${item.kode}|${item.lokasi_id}|${item.kondisi_id}`;
    opt.value = val;
    opt.text  = `${item.kode} - ${item.nama_barang} - ${item.lokasi} - ${item.kondisi}`;
    if (item.nama_barang) opt.dataset.nama = item.nama_barang;
    if (item.satuan)      opt.dataset.satuan = item.satuan;
    if (item.stok != null) opt.dataset.stok = item.stok;

    const harga = pickHarga(item);
    if (item.harga_dasar !== undefined || item.harga !== undefined || item.harga_satuan !== undefined) {
      opt.dataset.harga = harga;
    }
    select.appendChild(opt);

    // Pencocokan barang otomatis berdasarkan URL
    if (paramKode && String(item.kode).trim().toLowerCase() === String(paramKode).trim().toLowerCase()) {
      if (!fallbackMatchValue) fallbackMatchValue = val;
      if (paramLokasi && paramKondisi
          && String(item.lokasi_id) === String(paramLokasi)
          && String(item.kondisi_id) === String(paramKondisi)) {
        exactMatchValue = val;
      }
    }
  });

  // Barang dari URL ditemukan -> jadikan pilihan aktif + isi otomatis field lain
  const targetValueToSelect = exactMatchValue || fallbackMatchValue;
  if (targetValueToSelect) {
    select.value = targetValueToSelect;

    // Isi otomatis dari tombol Musnahkan / Retur (dashboard).
    // Validasi dijalankan setelah stok barang selesai dimuat (lihat onSelectChange).
    const prefill = {
      jumlah_keluar: urlParams.get('jumlah'),
      harga_jual:    urlParams.get('harga_jual'),
      catatan:       urlParams.get('catatan'),
      penerima:      urlParams.get('penerima'),
      lokasi_tujuan: urlParams.get('lokasi_tujuan'),
    };
    Object.entries(prefill).forEach(([id, value]) => {
      if (value === null) return;
      const el = document.getElementById(id);
      if (el) el.value = value;
    });
  }
}

// Mengambil detail khusus saat barang dipilih
async function fetchDetail(kode, lokasi, kondisi) {
  const DETAIL_URL = "<?php echo e(route('barang-keluar.detail-barang')); ?>";
  const url = `${DETAIL_URL}?kode_barang=${encodeURIComponent(kode)}&id_lokasi=${encodeURIComponent(lokasi)}&id_kondisi=${encodeURIComponent(kondisi)}`;
  const res = await fetch(url);
  const data = await res.json();

  document.getElementById('nama_barang').value   = data.nama_barang ?? document.getElementById('nama_barang').value;
  document.getElementById('satuan').value        = data.satuan ?? document.getElementById('satuan').value;
  document.getElementById('stok_tersedia').value = num(data.stok ?? document.getElementById('stok_tersedia').value);
  document.getElementById('harga_dasar').value   = pickHarga(data);

  // [Tambahan FEFO] simpan jumlah stok kadaluarsa untuk dicek saat validasi
  document.getElementById('stok_tersedia').dataset.stokKadaluarsa = num(data.stok_kadaluarsa);
  document.getElementById('stok_tersedia').dataset.stokLayak      = num(data.stok_layak ?? data.stok);
  document.getElementById('stok_keterangan').innerHTML = num(data.stok_kadaluarsa) > 0
    ? `Bisa dijual: <b>${num(data.stok_layak).toLocaleString('id-ID')} ${satuanBarang()}</b> &middot; `
      + `${num(data.stok_kadaluarsa).toLocaleString('id-ID')} ${satuanBarang()} sudah kadaluarsa`
    : '';
  tampilkanStatusFefo(data);

  // [Tambahan FEFO penuh] simpan daftar batch untuk pratinjau "akan diambil"
  window.fefoData = data;
  tampilkanRincianBatch();
}

// [Tambahan FEFO] Satuan barang yang dipilih (Gram, Pcs, Ml, ...) untuk semua pesan FEFO
function satuanBarang() {
  const s = (document.getElementById('satuan').value || '').trim();
  return s && s !== '-' ? s : 'unit';
}

// [Tambahan FEFO penuh] Satu banner status kadaluarsa untuk barang yang dipilih.
// Warna mengikuti kondisi paling penting: merah (ada yang sudah kadaluarsa) > kuning (kadaluarsa
// dalam 30 hari) > hijau (aman). Badge di kanan = stok yang bisa dijual.
function tampilkanStatusFefo(data) {
  const box = document.getElementById('info_fefo_status');
  if (!data || data.stok == null) {
    box.style.display = 'none';
    box.innerHTML = '';
    return;
  }

  const fmt      = n => num(n).toLocaleString('id-ID');
  const satuan   = satuanBarang();
  const tglPendek = s => {
    const d = new Date(s + 'T00:00:00');
    return isNaN(d) ? s : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
  };

  const kadaluarsa = num(data.stok_kadaluarsa);
  const segera     = num(data.stok_segera_kadaluarsa) > 0 && data.tanggal_segera_kadaluarsa && data.hari_menuju_kadaluarsa != null;
  const pemusnahan = ['Penghapusan', 'Retur'].includes(document.getElementById('catatan').value);

  // Kalimat "segera kadaluarsa" (dipakai di status kuning, dan sebagai baris kedua di status merah)
  let kalimatSegera = '';
  if (segera) {
    const jml  = `<b>${fmt(data.jumlah_segera_terdekat)} ${satuan}</b>`;
    const hari = num(data.hari_menuju_kadaluarsa);
    const tgl  = tglPendek(data.tanggal_segera_kadaluarsa);
    kalimatSegera = hari === 0 ? `${jml} kadaluarsa <b>hari ini</b>, keluarkan hari ini.`
                  : hari === 1 ? `${jml} kadaluarsa <b>besok</b> (${tgl}), keluarkan lebih dulu.`
                  :              `${jml} kadaluarsa ${tgl} (<b>${fmt(hari)} hari lagi</b>), keluarkan lebih dulu.`;
  }

  // Kotak sederhana (seperti kotak info di cPanel). Angka stok sudah tampil di bawah Stok Tersedia,
  // jadi kotak cukup berisi status + tindakan. Kalau stok aman, kotak tidak ditampilkan.
  let kelas, isi;
  if (kadaluarsa > 0) {
    kelas = 'fefo-kotak-merah';
    isi   = '&#9940; <b>Ada stok kadaluarsa.</b> '
          + (pemusnahan
              ? 'Batch yang sudah kadaluarsa akan diambil lebih dulu.'
              : 'Tidak ikut dijual, keluarkan lewat <b>Penghapusan</b> atau <b>Retur</b>.')
          + (kalimatSegera ? `<br>&#9888;&#65039; ${kalimatSegera}` : '');
  } else if (segera) {
    kelas = 'fefo-kotak-kuning';
    isi   = `&#9888;&#65039; ${kalimatSegera}`;
  } else {
    box.style.display = 'none';
    box.innerHTML = '';
    return;
  }

  box.innerHTML = `<div class="fefo-kotak ${kelas}">${isi}</div>`;
  box.style.display = '';
}

// [Tambahan FEFO penuh] Daftar batch urut FEFO + berapa yang akan diambil dari tiap batch.
// Aturannya sama dengan FefoService::rencanakan(): penjualan hanya dari batch yang belum
// kadaluarsa, Penghapusan/Retur boleh dari batch kadaluarsa (yang paling lama diambil duluan).
function tampilkanRincianBatch() {
  const box  = document.getElementById('info_batch');
  const data = window.fefoData;

  if (!data || !Array.isArray(data.batches) || data.batches.length === 0) {
    box.style.display = 'none';
    box.innerHTML = '';
    return;
  }

  const fmt        = n => num(n).toLocaleString('id-ID');
  const tgl        = s => {
    if (!s) return '-';
    const d = new Date(s + 'T00:00:00');
    return isNaN(d) ? s : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
  };
  const esc        = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const pemusnahan = ['Penghapusan', 'Retur'].includes(document.getElementById('catatan').value);
  const jumlah     = num(document.getElementById('jumlah_keluar').value);
  let kebutuhan    = jumlah;

  // Hitung berapa yang diambil dari tiap batch (urutan FEFO dari server)
  const daftar = data.batches.map(b => {
    const boleh = pemusnahan ? (b.layak || b.sudah_kadaluarsa) : b.layak;
    let ambil = 0;
    if (boleh && kebutuhan > 0) {
      ambil = Math.min(kebutuhan, num(b.sisa));
      kebutuhan -= ambil;
    }
    return { ...b, ambil };
  });
  const diambil = daftar.filter(b => b.ambil > 0);
  const kdl     = b => b.tanggal_kadaluarsa ? tgl(b.tanggal_kadaluarsa) : 'tanpa kadaluarsa';

  // Tiga angka ringkasan (kartu): batch diambil, kadaluarsa terdekat yang diambil, sisa stok setelah keluar
  const totalSisa   = daftar.reduce((t, b) => t + num(b.sisa), 0);
  const totalAmbil  = diambil.reduce((t, b) => t + b.ambil, 0);
  const angkaBatch  = jumlah > 0 ? `${fmt(diambil.length)} batch` : '-';
  const satuan      = satuanBarang();

  // Warna per batch, sama dengan banner status: merah = sudah kadaluarsa, kuning = <= 30 hari, hijau = aman
  const WARNA = {
    merah:  { garis: '#ef4444', latar: '#fef2f2', teks: '#b91c1c' },
    kuning: { garis: '#f59e0b', latar: '#fffbeb', teks: '#b45309' },
    hijau:  { garis: '#22c55e', latar: '#f0fdf4', teks: '#15803d' },
  };
  // Sisa hari menuju kadaluarsa: pakai data server (hari_ke_kadaluarsa); kalau tidak ada,
  // hitung sendiri dari tanggal kadaluarsa terhadap hari ini. null = batch tanpa tanggal kadaluarsa.
  const hariIni   = new Date(); hariIni.setHours(0, 0, 0, 0);
  const sisaHari  = b => {
    if (b.hari_ke_kadaluarsa != null) return num(b.hari_ke_kadaluarsa);
    if (!b.tanggal_kadaluarsa) return null;
    const d = new Date(b.tanggal_kadaluarsa + 'T00:00:00');
    return isNaN(d) ? null : Math.round((d - hariIni) / 86400000);
  };
  const statusBatch = b => {
    const h = sisaHari(b);
    if (b.sudah_kadaluarsa || (h != null && h < 0)) return 'merah';
    return h != null && h <= 30 ? 'kuning' : 'hijau';
  };
  const labelStatus = b => {
    const h = sisaHari(b);
    if (b.sudah_kadaluarsa || (h != null && h < 0)) return 'Sudah kadaluarsa';
    if (h == null) return 'Tanpa kadaluarsa';
    if (h === 0)   return 'Hari ini';
    return `${fmt(h)} hari lagi`;
  };

  // Kartu "Kadaluarsa Terdekat" ikut berwarna sesuai status batch pertama yang diambil
  const batchTerdekat = jumlah > 0 && diambil.length ? diambil[0] : null;
  const warnaKdl      = batchTerdekat ? WARNA[statusBatch(batchTerdekat)] : null;
  const angkaKdl      = batchTerdekat
    ? `<span style="color:${warnaKdl.teks};">${kdl(batchTerdekat)}</span>`
      + `<div style="font-size:11px; font-weight:600; color:${warnaKdl.teks};">${labelStatus(batchTerdekat)}</div>`
    : '-';
  const angkaSisa   = (jumlah > 0 ? fmt(totalSisa - totalAmbil) : fmt(totalSisa)) + ` <span style="font-size:13px;font-weight:600;">${esc(satuan)}</span>`;
  const keterangan  = (jumlah > 0
    ? 'Diambil otomatis mulai dari yang kadaluarsanya paling dekat (FEFO).'
    : `Ada ${fmt(daftar.length)} batch. Isi jumlah keluar untuk melihat yang akan diambil.`)
    + ' <i>Batch = kelompok barang dari satu kali barang masuk.</i>';

  // Keterangan lengkap tiap batch (saat dibuka)
  const kartu = daftar.map(b => {
    const aktif  = b.ambil > 0;
    const w      = WARNA[statusBatch(b)];
    // Status berupa teks berwarna dengan titik (bukan badge kapsul) supaya selalu sejajar dengan tulisan lain
    const status = `<span class="fefo-batch-status" style="color:${w.teks};">&#9679; ${labelStatus(b)}</span>`;
    const ambil  = aktif
      ? `<span class="fefo-batch-ambil">Diambil ${fmt(b.ambil)} ${esc(satuan)}</span>`
      : `<span class="fefo-batch-tidak">${!b.layak && !pemusnahan && !b.sudah_kadaluarsa ? 'Tidak dipakai' : 'Tidak diambil'}</span>`;
    const sisa   = `Sisa ${fmt(b.sisa)} ${esc(satuan)}`
                 + (aktif ? ` &rarr; <b>${fmt(num(b.sisa) - b.ambil)} ${esc(satuan)}</b>` : '');
    return `<div class="fefo-batch${aktif ? '' : ' fefo-batch-pudar'}" style="border-left-color:${w.garis}; background:${w.latar};">`
         + `<div class="fefo-batch-atas">`
         +   `<span class="fefo-batch-judul">Kadaluarsa ${kdl(b)}</span>`
         +   ambil
         + `</div>`
         + `<div class="fefo-batch-bawah">${status} &middot; Masuk ${tgl(b.tanggal_masuk)} &middot; ${sisa}</div>`
         + `</div>`;
  }).join('');

  const kurang = (jumlah > 0 && kebutuhan > 0)
    ? `<div class="text-danger mt-2">Kurang <b>${fmt(kebutuhan)} ${esc(satuan)}</b> dari stok yang boleh dipakai.</div>`
    : '';

  // Progressive disclosure (bertahap, supaya pengguna tidak kewalahan):
  //   1) awalnya hanya judul,
  //   2) judul diklik -> 3 kartu angka + link,
  //   3) link diklik  -> rincian per batch.
  // Posisi buka/tutup dipertahankan saat isi diperbarui (jumlah/catatan diganti).
  const ringkasanTerbuka = window.fefoRingkasanTerbuka === true;
  const terbuka          = window.fefoRincianTerbuka === true;

  box.innerHTML =
      `<button type="button" class="fefo-judul" onclick="toggleRingkasanBatch()" aria-expanded="${ringkasanTerbuka}">`
    +   `Stok Diambil dari Mana?`
    +   (jumlah > 0 ? '' : `<span style="font-weight:400; font-size:12px; color:#94a3b8;">(isi jumlah keluar dulu)</span>`)
    +   `<span class="fefo-panah${ringkasanTerbuka ? ' terbuka' : ''}">&#9660;</span>`
    + `</button>`
    + `<div style="display:${ringkasanTerbuka ? 'block' : 'none'};">`
    + `<div class="fefo-grid">`
    +   `<div class="fefo-kartu"><div class="fefo-label">Batch Diambil</div><div class="fefo-angka">${angkaBatch}</div></div>`
    +   `<div class="fefo-kartu"${warnaKdl ? ` style="border-bottom-color:${warnaKdl.garis};"` : ''}><div class="fefo-label">Kadaluarsa Terdekat</div><div class="fefo-angka">${angkaKdl}</div></div>`
    +   `<div class="fefo-kartu"><div class="fefo-label">Sisa Setelah Keluar</div><div class="fefo-angka">${angkaSisa}</div></div>`
    + `</div>`
    + kurang
    + `<button type="button" class="fefo-link" onclick="toggleRincianBatch()">`
    +   (terbuka ? 'Sembunyikan rincian per batch' : 'Lihat rincian per batch (klik untuk lebih lanjut)')
    + `</button>`
    + `<div id="fefo_rincian" style="display:${terbuka ? 'block' : 'none'};">`
    +   `<div style="color:#64748b; font-size:12px; margin-top:6px;">${keterangan}</div>`
    +   kartu
    + `</div>`
    + `</div>`;
  box.style.display = '';
}

// [Tambahan FEFO penuh] Buka/tutup kartu ringkasan (klik judul)
function toggleRingkasanBatch() {
  window.fefoRingkasanTerbuka = !(window.fefoRingkasanTerbuka === true);
  tampilkanRincianBatch();
}

// [Tambahan FEFO penuh] Buka/tutup rincian per batch (klik link)
function toggleRincianBatch() {
  window.fefoRincianTerbuka = !(window.fefoRincianTerbuka === true);
  tampilkanRincianBatch();
}

// [Tambahan FEFO penuh] Penjualan BOLEH, tapi maksimal sebanyak stok yang belum kadaluarsa
// (batch kadaluarsa tidak ikut dijual). Penghapusan & Retur boleh sampai seluruh stok.
// Pesannya tampil di bawah kolom Jumlah Keluar. Mengembalikan true kalau aman disimpan.
function validateKadaluarsa() {
  const stokEl         = document.getElementById('stok_tersedia');
  const stokKadaluarsa = num(stokEl.dataset.stokKadaluarsa);
  const stokLayak      = num(stokEl.dataset.stokLayak);
  const catatan        = document.getElementById('catatan').value;
  const jumlahEl       = document.getElementById('jumlah_keluar');
  const jumlah         = num(jumlahEl.value);
  const peringatan     = document.getElementById('jumlah_fefo_warning');
  const satuan         = satuanBarang();
  const fmt            = n => num(n).toLocaleString('id-ID');

  const penjualan  = catatan !== '' && !['Penghapusan', 'Retur'].includes(catatan);
  const melebihi   = penjualan && stokKadaluarsa > 0 && jumlah > stokLayak && jumlah <= num(stokEl.value);

  peringatan.innerHTML = melebihi
    ? `Yang bisa dijual hanya <b>${fmt(stokLayak)} ${satuan}</b>, karena ${fmt(stokKadaluarsa)} ${satuan} sudah kadaluarsa.`
    : '';
  peringatan.style.display = melebihi ? '' : 'none';
  if (melebihi) jumlahEl.classList.add('is-invalid');

  return !melebihi;
}

// Cek isian wajib sebelum konfirmasi (pengganti validasi bawaan browser yang berbahasa Inggris)
function cekIsianWajib() {
  const wajib = {
    kode_lokasi_kondisi: 'Barang',
    jumlah_keluar:       'Jumlah Keluar',
    harga_jual:          'Harga Jual / Unit',
    catatan:             'Catatan Pengeluaran',
    penerima:            'Penerima',
    lokasi_tujuan:       'Lokasi Tujuan',
  };
  return Object.entries(wajib)
    .filter(([id]) => !String(document.getElementById(id).value || '').trim())
    .map(([, label]) => label);
}

// Fungsi SweetAlert2 untuk konfirmasi simpan
function confirmSimpan(event) {
    event.preventDefault(); // Mencegah form langsung tersubmit

    // Tombol disabled = ada input yang belum valid (jumlah / harga), jangan lanjut
    if (document.getElementById('submitBtn').disabled) return;

    const kosong = cekIsianWajib();
    if (kosong.length > 0) {
        Swal.fire({
            title: 'Data belum lengkap',
            html: 'Mohon isi: <b>' + kosong.join(', ') + '</b>.',
            icon: 'warning',
            confirmButtonColor: '#f97316',
            confirmButtonText: 'Oke'
        });
        return;
    }

    Swal.fire({
        title: 'Konfirmasi Pengeluaran',
        text: "Apakah Anda yakin ingin mengeluarkan barang ini dari gudang?",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#f97316', // Warna oranye sesuai tema
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="bi bi-box-arrow-up me-1"></i> Ya, Keluarkan!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            // Jika user klik "Ya", submit form secara manual
            document.getElementById('barangKeluarForm').submit();
        }
    });
}

document.addEventListener('DOMContentLoaded', function () {
  const select        = document.getElementById('kode_lokasi_kondisi');
  const jumlahKeluar  = document.getElementById('jumlah_keluar');
  const hargaJual     = document.getElementById('harga_jual');
  const totalHarga    = document.getElementById('total_harga');
  const submitBtn     = document.getElementById('submitBtn');

  // Load Data & Auto Select dari URL
  loadPilihanBarang().then(() => {
    if (select.value) select.dispatchEvent(new Event('change'));
  });

  async function onSelectChange() {
    const val = select.value;
    if (!val) return;

    const [kode, lokasi, kondisi] = val.split('|');
    document.getElementById('kode_barang').value = kode;
    document.getElementById('id_lokasi').value   = lokasi;
    document.getElementById('id_kondisi').value  = kondisi;

    const opt = select.options[select.selectedIndex];
    if (opt) {
      if (opt.dataset.nama)   document.getElementById('nama_barang').value = opt.dataset.nama;
      if (opt.dataset.satuan) document.getElementById('satuan').value      = opt.dataset.satuan;
      if (opt.dataset.stok != null) document.getElementById('stok_tersedia').value = num(opt.dataset.stok);
      if (opt.dataset.harga !== undefined) document.getElementById('harga_dasar').value = num(opt.dataset.harga);
    }

    await fetchDetail(kode, lokasi, kondisi);
    validateForm();
  }

  select.addEventListener('change', onSelectChange);

  function updateTotal() {
    let harga = num(hargaJual.value);
    if (harga < 0) harga = 0; // harga minus tidak ikut dihitung
    totalHarga.value = num(jumlahKeluar.value) * harga;
  }

  // ---- Validasi langsung: Jumlah Keluar & Harga Jual ----
  function validateJumlah() {
    // Hapus otomatis karakter non-angka (termasuk hasil paste)
    jumlahKeluar.value = jumlahKeluar.value.replace(/[^0-9]/g, '');

    const jumlahStr = jumlahKeluar.value;
    const jumlah    = num(jumlahStr);
    const stok      = num(document.getElementById('stok_tersedia').value);
    const warning   = document.getElementById('jumlah_warning');
    let pesan = '';

    if (jumlahStr === '' && jumlahKeluar.validity.badInput) {
      pesan = "Jumlah harus berupa angka.";
    } else if (!/^\d+$/.test(jumlahStr) && jumlahStr !== "") {
      pesan = "Jumlah harus bilangan bulat positif.";
    } else if (jumlah < 1 && jumlahStr !== "") {
      pesan = "Jumlah tidak boleh kurang dari 1.";
    } else if (jumlah > stok) {
      pesan = `Peringatan: Jumlah melebihi stok yang tersedia (${stok.toLocaleString('id-ID')}).`;
    }

    warning.textContent = pesan;
    jumlahKeluar.classList.toggle('is-invalid', pesan !== '');
    return pesan === '';
  }

  function validateHarga() {
    const raw     = hargaJual.value;
    const catatan = document.getElementById('catatan').value;
    const warning = document.getElementById('harga_warning');
    let pesan = '';

    if (raw === '') {
      // type=number mengosongkan value kalau isinya bukan angka valid (mis. hanya "-")
      if (hargaJual.validity.badInput) pesan = "Harga jual harus berupa angka.";
    } else {
      const n = Number(raw);
      const isPemusnahanAtauRetur = ['Penghapusan', 'Retur'].includes(catatan);

      if (isNaN(n)) {
        pesan = "Harga jual harus berupa angka.";
      } else if (n < 0) {
        pesan = "Harga jual tidak boleh minus.";
      } else if (isPemusnahanAtauRetur) {
        // Penghapusan / Retur boleh isi 0 murni, tapi tidak boleh 000 atau 05000
        if (raw.length > 1 && raw.startsWith('0')) {
          pesan = "Harga jual tidak boleh diawali dengan angka 0.";
        }
      } else {
        // Penjualan / selain Penghapusan & Retur tidak boleh 0 maupun diawali angka 0
        if (raw.startsWith('0') || n === 0) {
          pesan = "Harga jual tidak boleh 0 atau diawali dengan angka 0 (Khusus untuk Penerimaan Penjualan).";
        }
      }
    }

    warning.textContent = pesan;
    hargaJual.classList.toggle('is-invalid', pesan !== '');
    return pesan === '';
  }

  // Tombol Simpan hanya aktif kalau jumlah DAN harga sama-sama valid
  function validateForm() {
    const jumlahOk = validateJumlah();
    const hargaOk  = validateHarga();
    const kadaluarsaOk = validateKadaluarsa(); // [Tambahan FEFO]
    submitBtn.disabled = !(jumlahOk && hargaOk && kadaluarsaOk);
    tampilkanRincianBatch(); // [Tambahan FEFO penuh] perbarui "akan diambil" saat jumlah/catatan berubah
    if (window.fefoData) tampilkanStatusFefo(window.fefoData); // kalimat banner menyesuaikan catatan
    updateTotal();
  }

  // Blokir karakter non-angka bulat saat diketik di Jumlah Keluar
  jumlahKeluar.addEventListener('keydown', function (e) {
    if (['e', 'E', '+', '-', '.', ','].includes(e.key)) {
      e.preventDefault();
    }
  });

  jumlahKeluar.addEventListener('input', validateForm);
  hargaJual.addEventListener('input', validateForm);
  document.getElementById('catatan').addEventListener('change', validateForm); // [Tambahan FEFO]

  // [Tambahan] Pencarian "Pilih Barang" memakai Select2, sama dengan form Barang Masuk.
  // - Pilihan dari Select2 diteruskan sebagai event 'change' biasa supaya onSelectChange tetap jalan.
  // - Kalau barang dipilih otomatis lewat kode (isian dari dashboard), tampilan Select2 ikut diperbarui.
  $(select).select2({
    theme: 'bootstrap-5',
    width: '100%',
    placeholder: 'Cari atau pilih barang (kode, nama, lokasi, kondisi)...',
  }).on('select2:select', function () {
    select.dispatchEvent(new Event('change'));
  });
  select.addEventListener('change', function () {
    $(select).trigger('change.select2');
  });
  validateForm();
});
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/vol10_1/infinityfree.com/if0_42591371/htdocs/resources/views/barangkeluar/create.blade.php ENDPATH**/ ?>