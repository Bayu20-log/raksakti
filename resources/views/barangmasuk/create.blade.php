@extends('layouts.app')
@section('content')

<!-- CDN jQuery & Select2 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />

<style>
    .btn-orange { background-color: #f97316; color: #fff; border: none; transition: 0.3s; }
    .btn-orange:hover { background-color: #ea580c; color: #fff; }
    .bg-dark-header { background-color: #1e293b !important; color: #fff; border-bottom: 2px solid #f97316; }
    .form-label { font-weight: 500; color: #4b5563; }
    
    .select2-container--bootstrap-5 .select2-selection {
        background-color: #f8fafc;
        border: 1px solid #dee2e6;
        padding: 0.375rem 0.75rem;
        min-height: 38px;
    }
</style>

<div class="container mt-2 mb-5">
    <h3 class="fw-bold mb-4" style="color: #374151;">Tambah Barang Masuk</h3>
    
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @php
        // Cocokkan nama pemasok dari PO dengan Master Data Pemasok (abaikan huruf besar/kecil dan spasi tepi)
        $namaPemasokPo = mb_strtolower(trim((string) request('pemasok')));
        $pemasokPo = $namaPemasokPo !== ''
            ? $pemasoks->first(fn ($p) => mb_strtolower(trim($p->nama_pemasok)) === $namaPemasokPo)
            : null;
    @endphp


    {{-- Info kalau form ini dibuka dari tombol "Realisasikan" pada PO --}}
    @if(request('po_kode'))
        <div class="alert alert-info">
            Form ini sudah terisi otomatis dari {{ request('po_kode') }} (item, jumlah, harga beli, pemasok, dan catatan).
            Lengkapi lokasi, kondisi, dan tanggal, lalu simpan.
        </div>
        @if($namaPemasokPo !== '' && !$pemasokPo)
            <div class="alert alert-warning">
                Pemasok "{{ request('pemasok') }}" dari PO tidak ada di Master Data Pemasok. Pilih pemasok secara manual.
            </div>
        @endif
    @endif

        
    {{-- Jumlah otomatis dari Batas Minimum Rendah (reorder point) kalau form dibuka untuk satu produk,
         misalnya dari tombol "Tambah Stok" di Notifikasi. Prefill dari prediksi tetap diutamakan. --}}
    @php
        $jumlahDefaultRop = null;
        if (request('kode_barang') && !request('jumlah')) {
            $ropBarang = \Illuminate\Support\Facades\DB::table('stock_thresholds')
                ->where('item_id', request('kode_barang'))
                ->value('low_threshold');
            if ($ropBarang > 0) {
                $jumlahDefaultRop = (int) ceil($ropBarang);
            }
        }
    @endphp
    @if($jumlahDefaultRop)
        <div class="alert alert-info">
            <i class="bi bi-info-circle me-1"></i>
            Form ini sudah terisi otomatis dari nilai reorder point. Silakan dilakukan penyesuaian jika dibutuhkan.
            Lengkapi pemasok, lokasi, kondisi, dan harga beli, lalu simpan.
        </div>
    @endif

    <form id="formBarangMasuk" method="POST" action="{{ route('barang-masuk.store') }}" onsubmit="confirmSimpan(event)">
        @csrf
        <div class="row g-4 form-grid-row">
            
            <!-- KOLOM KIRI -->
            <div class="col-md-6">
                {{-- Pilih Produk --}}
                <div class="mb-3">
                    <label for="kode_barang" class="form-label">Pilih Produk <span class="text-danger">*</span></label>
                    <select name="kode_barang" id="kode_barang" class="form-select select2-custom @error('kode_barang') is-invalid @enderror" data-placeholder="Cari atau pilih produk..." data-action="redirect" required>
                        <option value=""></option>
                        @foreach ($items as $item)
                            @php
                                $namaSatuan = optional($item->satuan)->nama_satuan;
                            @endphp
                            <option value="{{ $item->kode_barang }}"
                                    data-satuan="{{ $namaSatuan }}"
                                    data-stok="{{ $stokPerItem[$item->kode_barang] ?? 0 }}"
                                    data-satuan-beli="{{ $item->satuan_beli }}"
                                    data-faktor="{{ max(1, (int) ($item->faktor_konversi ?? 1)) }}"
                                    {{ (old('kode_barang') ?: request('kode_barang')) == $item->kode_barang ? 'selected' : '' }}>
                                {{ $item->kode_barang }} - {{ $item->nama_barang }}{{ $namaSatuan ? ' - ' . $namaSatuan : '' }}
                            </option>
                        @endforeach
                        <option value="ADD_NEW">Buat Produk Baru</option>
                    </select>
                    {{-- BM2: satuan, stok saat ini, dan konversi satuan beli untuk produk yang dipilih --}}
                    <div id="info_produk" class="alert alert-light border mt-2 mb-0 py-2 px-3" style="display:none; font-size:0.9em;" aria-live="polite">
                        <div>Satuan stok: <strong id="info_satuan">-</strong> &middot; Stok saat ini: <strong id="info_stok">0</strong></div>
                        <div id="info_konversi" class="text-muted" style="display:none;"></div>
                    </div>
                    @error('kode_barang') <div class="text-danger mt-1" style="font-size: 0.85em;">{{ $message }}</div> @enderror
                </div>
                
                {{-- Jumlah & Harga Beli --}}
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="jumlah">Jumlah <span id="label_satuan_stok" class="text-muted fw-normal"></span> <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah" id="jumlah" class="form-control bg-light @error('jumlah') is-invalid @enderror" min="1" step="1" inputmode="numeric" pattern="[0-9]*" value="{{ old('jumlah', request('jumlah', $jumlahDefaultRop)) }}" required>
                        <div id="jumlah_warning" class="text-danger mt-1 fw-medium" style="font-size: 0.85em;">@error('jumlah'){{ $message }}@enderror</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="harga_satuan">Harga Beli <span class="text-danger">*</span></label>
                        <input type="number" name="harga_satuan" id="harga_satuan" class="form-control bg-light @error('harga_satuan') is-invalid @enderror" min="1" value="{{ old('harga_satuan', request('harga_beli')) }}" required>
                        <div id="harga_warning" class="text-danger mt-1 fw-medium" style="font-size: 0.85em;">@error('harga_satuan'){{ $message }}@enderror</div>
                    </div>
                </div>
                
                {{-- BM2: hanya muncul bila produk punya satuan beli. Hasil konversi mengisi kolom Jumlah. --}}
                <div id="kotak_konversi" class="mb-3" style="display:none;">
                    <label class="form-label" for="jumlah_beli">Jumlah dalam <span id="label_satuan_beli">satuan beli</span> <span class="text-muted fw-normal">(opsional)</span></label>
                    <input type="number" id="jumlah_beli" class="form-control bg-light" min="1" step="1" inputmode="numeric" placeholder="Isi untuk menghitung jumlah otomatis">
                    <div id="hasil_konversi" class="form-text"></div>
                </div>

                {{-- Total Harga (Readonly) --}}
                <div class="mb-3">
                    <label class="form-label" for="total_harga">Total Harga</label>
                    <input type="number" name="total_harga" id="total_harga" class="form-control" readonly style="background-color: #e2e8f0;">
                </div>
                
                {{-- Tanggal Masuk & Kadaluarsa --}}
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="tanggal_masuk">Tanggal Masuk <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="tanggal_masuk" id="tanggal_masuk" class="form-control bg-light @error('tanggal_masuk') is-invalid @enderror" value="{{ old('tanggal_masuk', now()->format('Y-m-d\TH:i')) }}" required>
                        @error('tanggal_masuk') <div class="text-danger mt-1 fw-medium" style="font-size: 0.85em;">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="tanggal_kadaluarsa">Tanggal Kadaluarsa <span class="text-danger">*</span></label>
                        {{-- Hanya tanggal (jam tidak dipakai karena disimpan sebagai tanggal). min diatur JavaScript = tanggal masuk (BM-10) --}}
                        <input type="date" name="tanggal_kadaluarsa" id="tanggal_kadaluarsa" class="form-control bg-light @error('tanggal_kadaluarsa') is-invalid @enderror" value="{{ old('tanggal_kadaluarsa') }}" required>
                        <div id="kadaluarsa_warning" class="text-danger mt-1 fw-medium" style="font-size: 0.85em;"></div>
                        @error('tanggal_kadaluarsa') <div class="text-danger mt-1 fw-medium" style="font-size: 0.85em;">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN -->
            <div class="col-md-6">
                {{-- Pemasok --}}
                <div class="mb-3">
                    <label class="form-label" for="id_pemasok">Pemasok <span class="text-danger">*</span></label>
                    <select name="id_pemasok" id="id_pemasok" class="form-select select2-custom" data-placeholder="Cari pemasok..." data-action="#modalPemasok" required>
                        <option value=""></option>
                        @foreach ($pemasoks as $pemasok)
                            <option value="{{ $pemasok->id }}" {{ old('id_pemasok', $pemasokPo?->id) == $pemasok->id ? 'selected' : '' }}>
                                {{ $pemasok->nama_pemasok }}
                            </option>
                        @endforeach
                        <option value="ADD_NEW">Buat Pemasok Baru</option>
                    </select>
                </div>
                
                {{-- Lokasi --}}
                <div class="mb-3">
                    <label class="form-label" for="id_lokasi">Lokasi <span class="text-danger">*</span></label>
                    <select name="id_lokasi" id="id_lokasi" class="form-select select2-custom" data-placeholder="Cari lokasi gudang..." data-action="#modalLokasi" required>
                        <option value=""></option>
                        @foreach ($lokasis as $lokasi)
                            <option value="{{ $lokasi->id }}" {{ old('id_lokasi') == $lokasi->id ? 'selected' : '' }}>
                                {{ $lokasi->nama_lokasi }}
                            </option>
                        @endforeach
                        <option value="ADD_NEW">Buat Lokasi Baru</option>
                    </select>
                </div>
                
                {{-- Kondisi --}}
                <div class="mb-3">
                    <label class="form-label" for="id_kondisi">Kondisi <span class="text-danger">*</span></label>
                    <select name="id_kondisi" id="id_kondisi" class="form-select select2-custom" data-placeholder="Cari kondisi..." data-action="#modalKondisi" required>
                        <option value=""></option>
                        @foreach ($kondisis as $kondisi)
                            <option value="{{ $kondisi->id }}" {{ old('id_kondisi') == $kondisi->id ? 'selected' : '' }}>
                                {{ $kondisi->nama_kondisi }}
                            </option>
                        @endforeach
                        <option value="ADD_NEW">Buat Kondisi Baru</option>
                    </select>
                </div>
                
                {{-- Catatan --}}
                <div class="mb-3">
                    <label class="form-label" for="catatan">Catatan</label>
                    <textarea name="catatan" id="catatan" class="form-control bg-light" rows="3" placeholder="Tambahkan catatan khusus...">{{ old('catatan', request('catatan')) }}</textarea>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top form-btn-row">
            <a href="{{ route('barang-masuk.index') }}" class="btn btn-outline-secondary px-4 fw-medium">Batal</a>
            <button type="submit" id="submitBtn" class="btn btn-orange px-5 fw-bold"><i class="bi bi-save me-2"></i>Simpan</button>
        </div>
    </form>
</div>

<!-- MODAL PEMASOK -->
<div class="modal fade" id="modalPemasok" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header bg-dark-header">
        <h5 class="modal-title fw-bold">Tambah Pemasok Baru</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
         <div class="mb-3">
             <label class="form-label fw-medium text-secondary">Nama Pemasok <span class="text-danger">*</span></label>
             <input type="text" id="input_nama_pemasok" class="form-control" placeholder="Contoh: PT. Sumber Makmur">
             <div id="error_pemasok" class="text-danger mt-1 fw-medium" style="display: none; font-size: 0.875em;"></div>
         </div>
         <div class="mb-3">
             <label class="form-label fw-medium text-secondary">Nama PIC <span class="text-danger">*</span></label>
             <input type="text" id="input_pic_pemasok" class="form-control" placeholder="Nama penanggung jawab">
         </div>
         <div class="mb-2">
             <label class="form-label fw-medium text-secondary">Email <span class="text-danger">*</span></label>
             <input type="email" id="input_email_pemasok" class="form-control" placeholder="email@perusahaan.com">
         </div>
      </div>
      <div class="modal-footer border-0 pb-4 pe-4">
        <button type="button" class="btn btn-outline-secondary px-4 fw-medium" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-orange px-4 fw-bold" onclick="simpanPemasok()" id="btnSavePemasok">Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL LOKASI -->
<div class="modal fade" id="modalLokasi" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header bg-dark-header">
        <h5 class="modal-title fw-bold">Tambah Lokasi Baru</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
         <div class="mb-3">
             <label class="form-label fw-medium text-secondary">Nama Lokasi <span class="text-danger">*</span></label>
             <input type="text" id="input_nama_lokasi" class="form-control" placeholder="Contoh: Gudang A, Rak B">
             <div id="error_lokasi" class="text-danger mt-1 fw-medium" style="display: none; font-size: 0.875em;"></div>
         </div>
         <div class="mb-2">
             <label class="form-label fw-medium text-secondary">Deskripsi <span class="text-muted fw-normal">(Opsional)</span></label>
             <textarea id="input_deskripsi_lokasi" class="form-control" rows="2"></textarea>
         </div>
      </div>
      <div class="modal-footer border-0 pb-4 pe-4">
        <button type="button" class="btn btn-outline-secondary px-4 fw-medium" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-orange px-4 fw-bold" onclick="simpanLokasi()" id="btnSaveLokasi">Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL KONDISI -->
<div class="modal fade" id="modalKondisi" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header bg-dark-header">
        <h5 class="modal-title fw-bold">Tambah Kondisi Baru</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
         <div class="mb-3">
             <label class="form-label fw-medium text-secondary">Nama Kondisi <span class="text-danger">*</span></label>
             <input type="text" id="input_nama_kondisi" class="form-control" placeholder="Contoh: Baik, Rusak">
             <div id="error_kondisi" class="text-danger mt-1 fw-medium" style="display: none; font-size: 0.875em;"></div>
         </div>
         <div class="mb-2">
             <label class="form-label fw-medium text-secondary">Deskripsi <span class="text-muted fw-normal">(Opsional)</span></label>
             <textarea id="input_deskripsi_kondisi" class="form-control" rows="2"></textarea>
         </div>
      </div>
      <div class="modal-footer border-0 pb-4 pe-4">
        <button type="button" class="btn btn-outline-secondary px-4 fw-medium" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-orange px-4 fw-bold" onclick="simpanKondisi()" id="btnSaveKondisi">Simpan</button>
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
                let targetAction = $(this).data('action');
                
                // Cek apakah aksinya pindah halaman atau buka modal
                if (targetAction === 'redirect') {
                    window.location.href = "{{ route('item.create') }}?redirect=barang-masuk";
                } else {
                    let modal = new bootstrap.Modal(document.querySelector(targetAction));
                    modal.show();
                }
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

    function updateTotalHarga() {
        let jumlah = parseInt(document.getElementById('jumlah').value, 10) || 0;
        let harga = parseFloat(document.getElementById('harga_satuan').value) || 0;
        if (jumlah < 1) jumlah = 0;
        if (harga <= 0) harga = 0;
        document.getElementById('total_harga').value = (jumlah * harga).toFixed(2);
    }

    function updateSubmitButtonState() {
        const isJumlahValid  = document.getElementById('jumlah_warning').textContent === '';
        const isHargaValid   = document.getElementById('harga_warning').textContent === '';
        const isTanggalValid = document.getElementById('kadaluarsa_warning').textContent === '';
        document.getElementById('submitBtn').disabled = !(isJumlahValid && isHargaValid && isTanggalValid);
    }

    // BM-10: Tanggal Kadaluarsa tidak boleh sebelum Tanggal Masuk (dibandingkan per tanggal, jam tidak dipakai)
    function validateTanggal() {
        const masuk   = document.getElementById('tanggal_masuk');
        const kad     = document.getElementById('tanggal_kadaluarsa');
        const warning = document.getElementById('kadaluarsa_warning');
        const tglMasuk = (masuk.value || '').slice(0, 10);

        // Kalender kadaluarsa tidak bisa memilih tanggal sebelum tanggal masuk
        kad.min = tglMasuk;

        let pesan = '';
        if (tglMasuk && kad.value && kad.value < tglMasuk) {
            pesan = 'Tanggal kadaluarsa tidak boleh sebelum tanggal masuk.';
        }

        warning.textContent = pesan;
        kad.classList.toggle('is-invalid', pesan !== '');
        // Pesan Bahasa Indonesia untuk validasi browser (menggantikan pesan bawaan berbahasa Inggris)
        kad.setCustomValidity(pesan);
        updateSubmitButtonState();
        return pesan === '';
    }

    document.getElementById('tanggal_masuk').addEventListener('change', validateTanggal);
    document.getElementById('tanggal_masuk').addEventListener('input', validateTanggal);
    document.getElementById('tanggal_kadaluarsa').addEventListener('change', validateTanggal);
    document.getElementById('tanggal_kadaluarsa').addEventListener('input', validateTanggal);

    // Validasi langsung untuk input Jumlah (hanya angka bulat >= 1)
    function validateJumlah() {
        const input   = document.getElementById('jumlah');
        const warning = document.getElementById('jumlah_warning');
        
        // Hapus otomatis karakter non-angka jika hasil paste
        input.value = input.value.replace(/[^0-9]/g, '');
        
        const raw = input.value;
        let pesan = '';

        if (raw === '') {
            if (input.validity.badInput) pesan = 'Jumlah harus berupa angka.';
        } else {
            const n = Number(raw);
            if (!Number.isInteger(n)) pesan = 'Jumlah harus berupa angka bulat.';
            else if (n < 1)           pesan = 'Jumlah minimal adalah 1.';
        }

        warning.textContent = pesan;
        input.classList.toggle('is-invalid', pesan !== '');
        updateSubmitButtonState();
        return pesan === '';
    }

    // Peringatan langsung saat Harga Beli diisi nilai 0, awalan 0, atau minus
    function validateHargaBeli() {
        const input   = document.getElementById('harga_satuan');
        const warning = document.getElementById('harga_warning');
        const raw     = input.value;
        let pesan = '';

        if (raw === '') {
            // type=number mengosongkan value kalau isinya bukan angka valid (mis. hanya "-")
            if (input.validity.badInput) pesan = 'Harga beli harus berupa angka.';
        } else {
            const n = Number(raw);
            if (isNaN(n))                 pesan = 'Harga beli harus berupa angka.';
            else if (n < 0)               pesan = 'Harga beli tidak boleh minus.';
            else if (raw.startsWith('0')) pesan = 'Harga beli tidak boleh 0 atau diawali dengan angka 0.';
            else if (n === 0)             pesan = 'Harga beli tidak boleh 0.';
        }

        warning.textContent = pesan;
        input.classList.toggle('is-invalid', pesan !== '');
        updateSubmitButtonState();
        return pesan === '';
    }

    // Blokir tombol karakter non-angka bulat saat diketik di kolom Jumlah
    document.getElementById('jumlah').addEventListener('keydown', function (e) {
        if (['e', 'E', '+', '-', '.', ','].includes(e.key)) {
            e.preventDefault();
        }
    });

    document.getElementById('jumlah').addEventListener('input', function () {
        validateJumlah();
        updateTotalHarga();
    });

    document.getElementById('harga_satuan').addEventListener('input', function () {
        validateHargaBeli();
        updateTotalHarga();
    });

    // BM2: tampilkan satuan, stok saat ini, dan konversi satuan beli setelah produk dipilih
    const angkaId = (n) => Number(n).toLocaleString('id-ID');
    function tampilkanInfoProduk() {
        const opt   = document.querySelector('#kode_barang option:checked');
        const kotak = document.getElementById('info_produk');
        const konv  = document.getElementById('info_konversi');
        const kotakKonversi = document.getElementById('kotak_konversi');

        if (!opt || !opt.value || opt.value === 'ADD_NEW') {
            kotak.style.display = 'none';
            kotakKonversi.style.display = 'none';
            document.getElementById('label_satuan_stok').textContent = '';
            return;
        }

        const satuan = opt.dataset.satuan || '-';
        const stok   = Number(opt.dataset.stok || 0);
        const beli   = (opt.dataset.satuanBeli || '').trim();
        const faktor = Number(opt.dataset.faktor || 1);

        document.getElementById('info_satuan').textContent = satuan;
        document.getElementById('info_stok').textContent = angkaId(stok) + ' ' + satuan;
        document.getElementById('label_satuan_stok').textContent = satuan !== '-' ? '(dalam ' + satuan + ')' : '';
        kotak.style.display = 'block';

        if (beli && faktor > 1) {
            konv.textContent = 'Satuan beli: ' + beli + ' (1 ' + beli + ' = ' + angkaId(faktor) + ' ' + satuan + ')';
            konv.style.display = 'block';
            document.getElementById('label_satuan_beli').textContent = beli;
            kotakKonversi.style.display = 'block';
        } else {
            konv.style.display = 'none';
            kotakKonversi.style.display = 'none';
        }
        document.getElementById('jumlah_beli').value = '';
        document.getElementById('hasil_konversi').textContent = '';
    }

    function hitungDariSatuanBeli() {
        const opt = document.querySelector('#kode_barang option:checked');
        const n   = parseInt(document.getElementById('jumlah_beli').value, 10);
        const faktor = Number(opt && opt.dataset.faktor || 1);
        const hasil = document.getElementById('hasil_konversi');

        if (!n || n < 1 || faktor < 2) { hasil.textContent = ''; return; }
        const total = n * faktor;
        hasil.textContent = n + ' ' + (opt.dataset.satuanBeli || '') + ' = ' + angkaId(total) + ' ' + (opt.dataset.satuan || '') + ' (kolom Jumlah diisi otomatis)';
        document.getElementById('jumlah').value = total;
        validateJumlah();
        updateTotalHarga();
    }

    $('#kode_barang').on('change', tampilkanInfoProduk);
    document.getElementById('jumlah_beli').addEventListener('input', hitungDariSatuanBeli);
    tampilkanInfoProduk();

    validateJumlah();
    validateHargaBeli();
    validateTanggal();
    if (document.getElementById('jumlah').value || document.getElementById('harga_satuan').value) {
        updateTotalHarga(); // hanya saat form kembali terisi (mis. setelah error validasi server)
    }

    function confirmSimpan(event) {
        event.preventDefault();
        if (!validateJumlah() || !validateHargaBeli() || !validateTanggal()) return;

        const aman = (t) => String(t).replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const teksPilihan = (id) => {
            const opt = document.querySelector('#' + id + ' option:checked');
            return opt && opt.value && opt.value !== 'ADD_NEW' ? opt.textContent.trim().replace(/\s+/g, ' ') : '-';
        };
        const tgl = (v) => {
            if (!v) return '-';
            const d = new Date(v);
            return isNaN(d) ? v : d.toLocaleString('id-ID', { day: '2-digit', month: 'long', year: 'numeric', hour: v.length > 10 ? '2-digit' : undefined, minute: v.length > 10 ? '2-digit' : undefined });
        };
        const opt     = document.querySelector('#kode_barang option:checked');
        const satuan  = opt && opt.dataset.satuan ? ' ' + opt.dataset.satuan : '';
        const jumlah  = Number(document.getElementById('jumlah').value || 0);
        const harga   = Number(document.getElementById('harga_satuan').value || 0);
        const catatan = document.getElementById('catatan').value.trim();

        const baris = [
            ['Produk', teksPilihan('kode_barang')],
            ['Jumlah', angkaId(jumlah) + satuan],
            ['Harga beli', 'Rp ' + angkaId(harga)],
            ['Total harga', 'Rp ' + angkaId(jumlah * harga)],
            ['Tanggal masuk', tgl(document.getElementById('tanggal_masuk').value)],
            ['Tanggal kadaluarsa', tgl(document.getElementById('tanggal_kadaluarsa').value)],
            ['Pemasok', teksPilihan('id_pemasok')],
            ['Lokasi', teksPilihan('id_lokasi')],
            ['Kondisi', teksPilihan('id_kondisi')],
        ];
        if (catatan) baris.push(['Catatan', catatan]);

        const html = '<table class="table table-sm text-start mb-0" style="font-size:0.92em;"><tbody>'
            + baris.map(([k, v]) => '<tr><th class="fw-medium text-secondary" style="width:42%;">' + aman(k) + '</th><td>' + aman(v) + '</td></tr>').join('')
            + '</tbody></table>';

        Swal.fire({
            title: 'Konfirmasi Penyimpanan',
            html: '<p class="mb-2">Periksa kembali data barang masuk berikut sebelum disimpan:</p>' + html,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#f97316',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="bi bi-save me-1"></i> Ya, Simpan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('formBarangMasuk').submit();
            }
        });
    }

    async function simpanPemasok() {
        const inputNama = document.getElementById('input_nama_pemasok').value;
        const inputPic = document.getElementById('input_pic_pemasok').value;
        const inputEmail = document.getElementById('input_email_pemasok').value;
        const errorDiv = document.getElementById('error_pemasok');
        const btnSave = document.getElementById('btnSavePemasok');
        errorDiv.style.display = 'none'; btnSave.disabled = true; btnSave.innerText = 'Menyimpan...';
        try {
            const response = await fetch("{{ route('pemasok.storeAjax') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ nama_pemasok: inputNama, nama_pic: inputPic, email: inputEmail })
            });
            const data = await response.json();
            if (response.ok) {
                var newOption = new Option(data.data.nama_pemasok, data.data.id, true, true);
                $('#id_pemasok').append(newOption).trigger('change');
                bootstrap.Modal.getInstance(document.getElementById('modalPemasok')).hide();
                document.getElementById('input_nama_pemasok').value = '';
                document.getElementById('input_pic_pemasok').value = '';
                document.getElementById('input_email_pemasok').value = '';
            } else {
                errorDiv.innerText = data.message || 'Gagal menyimpan data';
                errorDiv.style.display = 'block';
            }
        } catch (error) { errorDiv.innerText = 'Terjadi kesalahan sistem.'; errorDiv.style.display = 'block'; } 
        finally { btnSave.disabled = false; btnSave.innerText = 'Simpan'; }
    }

    async function simpanLokasi() {
        const inputNama = document.getElementById('input_nama_lokasi').value;
        const inputDeskripsi = document.getElementById('input_deskripsi_lokasi').value;
        const errorDiv = document.getElementById('error_lokasi');
        const btnSave = document.getElementById('btnSaveLokasi');
        errorDiv.style.display = 'none'; btnSave.disabled = true; btnSave.innerText = 'Menyimpan...';
        try {
            const response = await fetch("{{ route('lokasi.storeAjax') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ nama_lokasi: inputNama, deskripsi: inputDeskripsi })
            });
            const data = await response.json();
            if (response.ok) {
                var newOption = new Option(data.data.nama_lokasi, data.data.id, true, true);
                $('#id_lokasi').append(newOption).trigger('change');
                bootstrap.Modal.getInstance(document.getElementById('modalLokasi')).hide();
                document.getElementById('input_nama_lokasi').value = '';
            } else {
                errorDiv.innerText = data.message || 'Gagal menyimpan data';
                errorDiv.style.display = 'block';
            }
        } catch (error) { errorDiv.innerText = 'Terjadi kesalahan sistem.'; errorDiv.style.display = 'block'; } 
        finally { btnSave.disabled = false; btnSave.innerText = 'Simpan'; }
    }

    async function simpanKondisi() {
        const inputNama = document.getElementById('input_nama_kondisi').value;
        const inputDeskripsi = document.getElementById('input_deskripsi_kondisi').value;
        const errorDiv = document.getElementById('error_kondisi');
        const btnSave = document.getElementById('btnSaveKondisi');
        errorDiv.style.display = 'none'; btnSave.disabled = true; btnSave.innerText = 'Menyimpan...';
        try {
            const response = await fetch("{{ route('kondisi.storeAjax') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ nama_kondisi: inputNama, deskripsi: inputDeskripsi })
            });
            const data = await response.json();
            if (response.ok) {
                var newOption = new Option(data.data.nama_kondisi, data.data.id, true, true);
                $('#id_kondisi').append(newOption).trigger('change');
                bootstrap.Modal.getInstance(document.getElementById('modalKondisi')).hide();
                document.getElementById('input_nama_kondisi').value = '';
            } else {
                errorDiv.innerText = data.message || 'Gagal menyimpan data';
                errorDiv.style.display = 'block';
            }
        } catch (error) { errorDiv.innerText = 'Terjadi kesalahan sistem.'; errorDiv.style.display = 'block'; } 
        finally { btnSave.disabled = false; btnSave.innerText = 'Simpan'; }
    }
</script>
@endsection