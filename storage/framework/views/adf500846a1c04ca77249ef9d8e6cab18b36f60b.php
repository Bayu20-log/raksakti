<?php $__env->startSection('content'); ?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />

<style>
    .btn-orange { background-color: #f97316; color: #fff; border: none; transition: 0.3s; }
    .btn-orange:hover { background-color: #ea580c; color: #fff; }
    .bg-dark-header { background-color: #1e293b !important; color: #fff; border-bottom: 2px solid #f97316; }
    
    .preview-box { width: 100%; height: 150px; border: 2px dashed #cbd5e1; border-radius: 8px; display: flex; align-items: center; justify-content: center; background-color: #f8fafc; overflow: hidden; margin-top: 10px; }
    .preview-box img { max-width: 100%; max-height: 100%; object-fit: contain; }
    .form-label { font-weight: 500; color: #4b5563; }
    .select2-container--bootstrap-5 .select2-selection { background-color: #f8fafc; border: 1px solid #dee2e6; padding: 0.375rem 0.75rem; min-height: 38px; }
</style>

<div class="container mt-2 mb-5">
    <h3 class="fw-bold mb-4" style="color: #374151;">Tambah Produk</h3>
    
    <?php if($errors->any()): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($error); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    <form id="formItem" action="<?php echo e(route('item.store')); ?>" method="POST" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        
        <!-- Perekam Jejak Asal Halaman -->
        <input type="hidden" name="redirect_to" value="<?php echo e(request('redirect')); ?>">

        <div class="row g-4 form-grid-row">
            <!-- KOLOM KIRI -->
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="nama_barang" class="form-label">Nama Produk <span class="text-danger">*</span></label>
                    <input type="text" name="nama_barang" id="nama_barang" class="form-control bg-light <?php $__errorArgs = ['nama_barang'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('nama_barang')); ?>" placeholder="Masukkan nama produk" required>
                    <div id="nama_barang_warning" class="invalid-feedback fw-medium mt-1" style="font-size: 0.85em;"><?php $__errorArgs = ['nama_barang'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><?php echo e($message); ?><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                </div>
                
                <div class="mb-3">
                    <label for="id_kategori" class="form-label">Kategori <span class="text-danger">*</span></label>
                    <select name="id_kategori" id="id_kategori" class="form-select select2-custom" data-placeholder="Pilih atau cari kategori..." data-modal="#modalKategori" required>
                        <option value=""></option>
                        <option value="ADD_NEW">Buat Kategori Baru</option>
                        <?php $__currentLoopData = $kategori; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($k->id); ?>" <?php echo e(old('id_kategori') == $k->id ? 'selected' : ''); ?>><?php echo e($k->kategori); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="foto" class="form-label">Foto Produk</label>
                    <div class="d-flex gap-3 align-items-start flex-column flex-sm-row">
                        <div class="preview-box w-100" id="previewBox" style="max-width: 300px;">
                            <span id="previewText" class="text-muted fw-medium"><i class="bi bi-image me-1"></i>Preview Foto</span>
                            <img id="imagePreview" style="display: none;">
                        </div>
                        <div class="w-100 mt-sm-auto mb-sm-auto text-start">
                            <input type="file" name="foto" id="foto" class="d-none" accept="image/*" onchange="previewFile(event)">
                            <button type="button" class="btn btn-outline-secondary bg-white px-4 fw-medium" onclick="document.getElementById('foto').click()">Pilih File</button>
                            <div class="text-muted mt-2" style="font-size: 0.85em;">Format: JPG, PNG. Maksimal 2MB.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN -->
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="harga_dasar" class="form-label">Harga Dasar <span class="text-danger">*</span></label>
                    <input type="number" name="harga_dasar" id="harga_dasar" class="form-control bg-light <?php $__errorArgs = ['harga_dasar'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('harga_dasar')); ?>" placeholder="Rp" required>
                    <div id="harga_dasar_warning" class="text-danger mt-1 fw-medium" style="font-size: 0.85em;"><?php $__errorArgs = ['harga_dasar'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><?php echo e($message); ?><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                </div>
                
                <div class="mb-3">
                    <label for="id_satuan" class="form-label">Satuan <span class="text-danger">*</span></label>
                    <select name="id_satuan" id="id_satuan" class="form-select select2-custom" data-placeholder="Pilih atau cari satuan..." data-modal="#modalSatuan" required>
                        <option value=""></option>
                        <option value="ADD_NEW">Buat Satuan Baru</option>
                        <?php $__currentLoopData = $satuan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($s->id); ?>" <?php echo e(old('id_satuan') == $s->id ? 'selected' : ''); ?>><?php echo e($s->nama_satuan); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label">Catatan / Deskripsi</label>
                    <textarea name="deskripsi" id="deskripsi" class="form-control bg-light" rows="5" placeholder="Tambahkan catatan khusus untuk produk ini..."><?php echo e(old('deskripsi')); ?></textarea>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top form-btn-row">
            <!-- Jika datang dari Barang Masuk, Batal akan mengarah ke Barang Masuk -->
            <a href="<?php echo e(request('redirect') == 'barang-masuk' ? route('barang-masuk.create') : route('item.index')); ?>" class="btn btn-outline-secondary px-4 fw-medium">Batal</a>
            <button type="submit" id="btnSimpanItem" class="btn btn-orange px-5 fw-bold"><i class="bi bi-save me-2"></i>Simpan</button>
        </div>
    </form>
</div>

<!-- MODAL KATEGORI -->
<div class="modal fade" id="modalKategori" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header bg-dark-header">
        <h5 class="modal-title fw-bold">Tambah Kategori Baru</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
         <div class="mb-3">
             <label class="form-label fw-medium text-secondary">Nama Kategori <span class="text-danger">*</span></label>
             <input type="text" id="input_kategori_baru" class="form-control" placeholder="Masukkan nama kategori">
             <div id="error_kategori" class="text-danger mt-1 fw-medium" style="display: none; font-size: 0.875em;"></div>
         </div>
         <div class="mb-2">
             <label class="form-label fw-medium text-secondary">Deskripsi <span class="text-muted fw-normal">(Opsional)</span></label>
             <textarea id="input_deskripsi_kategori" class="form-control" rows="2" placeholder="Penjelasan singkat kategori..."></textarea>
         </div>
      </div>
      <div class="modal-footer border-0 pb-4 pe-4">
        <button type="button" class="btn btn-outline-secondary px-4 fw-medium" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-orange px-4 fw-bold" onclick="simpanKategori()" id="btnSaveKategori">Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL SATUAN -->
<div class="modal fade" id="modalSatuan" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header bg-dark-header">
        <h5 class="modal-title fw-bold">Tambah Satuan Baru</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
         <div class="mb-2">
             <label class="form-label fw-medium text-secondary">Nama Satuan <span class="text-danger">*</span></label>
             <input type="text" id="input_satuan_baru" class="form-control" placeholder="Contoh: Pcs, Kg, Box">
             <div id="error_satuan" class="text-danger mt-1 fw-medium" style="display: none; font-size: 0.875em;"></div>
         </div>
      </div>
      <div class="modal-footer border-0 pb-4 pe-4">
        <button type="button" class="btn btn-outline-secondary px-4 fw-medium" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-orange px-4 fw-bold" onclick="simpanSatuan()" id="btnSaveSatuan">Simpan</button>
      </div>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('.select2-custom').select2({
            theme: 'bootstrap-5',
            placeholder: function(){ return $(this).data('placeholder'); },
            templateResult: formatOpsiSelect
        }).on('select2:select', function (e) {
            if (e.params.data.id === 'ADD_NEW') {
                $(this).val('').trigger('change');
                let targetModal = $(this).data('modal');
                let modal = new bootstrap.Modal(document.querySelector(targetModal));
                modal.show();
            }
        });

        function formatOpsiSelect (opsi) {
            if (!opsi.id) { return opsi.text; }
            if (opsi.id === 'ADD_NEW') {
                return $('<span style="color: #f97316; font-weight: bold;"><i class="fa-solid fa-plus me-1"></i> ' + opsi.text + '</span>');
            }
            return opsi.text;
        }
    });

    function previewFile(event) {
        const file = event.target.files[0];
        const previewImg = document.getElementById('imagePreview');
        const previewText = document.getElementById('previewText');
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                previewImg.style.display = 'block';
                previewText.style.display = 'none';
            }
            reader.readAsDataURL(file);
        } else {
            previewImg.src = '';
            previewImg.style.display = 'none';
            previewText.style.display = 'block';
        }
    }

    async function simpanKategori() {
        const inputNama = document.getElementById('input_kategori_baru').value;
        const inputDeskripsi = document.getElementById('input_deskripsi_kategori').value;
        const errorDiv = document.getElementById('error_kategori');
        const btnSave = document.getElementById('btnSaveKategori');
        errorDiv.style.display = 'none'; btnSave.disabled = true; btnSave.innerText = 'Menyimpan...';
        try {
            const response = await fetch("<?php echo e(route('kategori.storeAjax')); ?>", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>' },
                body: JSON.stringify({ kategori: inputNama, deskripsi: inputDeskripsi })
            });
            const data = await response.json();
            if (response.ok) {
                var newOption = new Option(data.data.kategori, data.data.id, true, true);
                $('#id_kategori').append(newOption).trigger('change');
                bootstrap.Modal.getInstance(document.getElementById('modalKategori')).hide();
                document.getElementById('input_kategori_baru').value = '';
                document.getElementById('input_deskripsi_kategori').value = '';
            } else {
                errorDiv.innerText = data.message || 'Gagal menyimpan data';
                errorDiv.style.display = 'block';
            }
        } catch (error) { errorDiv.innerText = 'Terjadi kesalahan sistem.'; errorDiv.style.display = 'block'; } 
        finally { btnSave.disabled = false; btnSave.innerText = 'Simpan'; }
    }

    async function simpanSatuan() {
        const inputVal = document.getElementById('input_satuan_baru').value;
        const errorDiv = document.getElementById('error_satuan');
        const btnSave = document.getElementById('btnSaveSatuan');
        errorDiv.style.display = 'none'; btnSave.disabled = true; btnSave.innerText = 'Menyimpan...';
        try {
            const response = await fetch("<?php echo e(route('satuan.storeAjax')); ?>", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>' },
                body: JSON.stringify({ nama_satuan: inputVal })
            });
            const data = await response.json();
            if (response.ok) {
                var newOption = new Option(data.data.nama_satuan, data.data.id, true, true);
                $('#id_satuan').append(newOption).trigger('change');
                bootstrap.Modal.getInstance(document.getElementById('modalSatuan')).hide();
                document.getElementById('input_satuan_baru').value = '';
            } else {
                errorDiv.innerText = data.message || 'Gagal menyimpan data';
                errorDiv.style.display = 'block';
            }
        } catch (error) { errorDiv.innerText = 'Terjadi kesalahan sistem.'; errorDiv.style.display = 'block'; } 
        finally { btnSave.disabled = false; btnSave.innerText = 'Simpan'; }
    }
</script>

<script>
    // Validasi langsung (real-time) untuk Nama Produk & Harga Dasar
    (function () {
        const form      = document.getElementById('formItem');
        const submitBtn = document.getElementById('btnSimpanItem');

        // 1. Daftar nama produk yang sudah ada (diubah ke huruf kecil semua agar case-insensitive)
        const existingNames = <?php echo json_encode($existingItems ?? [], 15, 512) ?>.map(nama => nama.trim().toLowerCase());
        const inputNama     = document.getElementById('nama_barang');
        const warningNama   = document.getElementById('nama_barang_warning');

        // 2. Field numerik
        const fields = [
            { input: document.getElementById('harga_dasar'), warning: document.getElementById('harga_dasar_warning'), label: 'Harga dasar', bulat: false },
        ];

        function cekNamaProduk() {
            const val = inputNama.value.trim().toLowerCase();
            let pesan = '';

            if (val !== '' && existingNames.includes(val)) {
                pesan = 'Nama produk sudah ada. Gunakan nama yang berbeda.';
            }

            warningNama.textContent = pesan;
            inputNama.classList.toggle('is-invalid', pesan !== '');
            return pesan === '';
        }

        function cekAngka(f) {
            const raw = f.input.value;
            let pesan = '';

            if (raw === '') {
                if (f.input.validity.badInput) pesan = f.label + ' harus berupa angka.';
            } else {
                const n = Number(raw);
                if (isNaN(n))                              pesan = f.label + ' harus berupa angka.';
                else if (n < 0)                            pesan = f.label + ' tidak boleh minus.';
                else if (raw.startsWith('0'))              pesan = f.label + ' tidak boleh diawali dengan angka 0.';
                else if (f.bulat && !Number.isInteger(n))  pesan = f.label + ' harus berupa bilangan bulat.';
            }

            f.warning.textContent = pesan;
            f.input.classList.toggle('is-invalid', pesan !== '');
            return pesan === '';
        }

        function cekSemua() {
            const namaValid  = cekNamaProduk();
            const angkaValid = fields.map(cekAngka).every(Boolean);
            const valid      = namaValid && angkaValid;
            
            submitBtn.disabled = !valid;
            return valid;
        }

        inputNama.addEventListener('input', cekSemua);
        fields.forEach(f => f.input.addEventListener('input', cekSemua));
        form.addEventListener('submit', function (e) { if (!cekSemua()) e.preventDefault(); });
        
        cekSemua();
    })();
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/vol10_1/infinityfree.com/if0_42591371/htdocs/resources/views/item/create.blade.php ENDPATH**/ ?>