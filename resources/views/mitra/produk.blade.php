@extends('layouts.mitra')

@section('title', 'Produk & Stok Surplus')

@php
    $placeholderFoto = asset('images/hero-food.jpg');
    $minDiskon = \App\Models\Product::MIN_DISCOUNT;
    $maxDiskon = \App\Models\Product::MAX_DISCOUNT;
@endphp

@section('content')
<style>
    .produk-page-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin-bottom: 20px;
    }
    .produk-page-title {
        margin: 0;
        font-size: 21px;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #1c1917;
    }
    .produk-page-subtitle {
        margin: 3px 0 0;
        font-size: 12.5px;
        color: #78716c;
    }
    .btn-tambah-surplus {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        border: 0;
        border-radius: 9999px;
        background: #ff6b1a;
        color: #ffffff;
        padding: 10px 20px;
        font-size: 13px;
        font-weight: 700;
        font-family: inherit;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(255, 107, 26, 0.24);
    }
    .btn-tambah-surplus:hover {
        background: #ea580c;
    }
    .produk-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
    }
    @media (max-width: 1180px) {
        .produk-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 700px) {
        .produk-grid {
            grid-template-columns: 1fr;
        }
    }
    .produk-card {
        background: #ffffff;
        border: 1px solid #ece8e1;
        border-radius: 20px;
        padding: 16px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-width: 0;
    }
    .produk-top {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }
    .produk-thumb {
        width: 68px;
        height: 68px;
        flex-shrink: 0;
        border-radius: 14px;
        overflow: hidden;
        background: #f5f5f4;
    }
    .produk-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .produk-meta {
        min-width: 0;
        flex: 1;
    }
    .produk-name {
        margin: 0;
        font-size: 14.5px;
        font-weight: 800;
        color: #1c1917;
        line-height: 1.25;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .produk-cat {
        margin: 2px 0 0;
        font-size: 11.5px;
        color: #78716c;
    }
    .produk-price-row {
        margin-top: 7px;
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        gap: 5px;
    }
    .produk-price {
        font-size: 15px;
        font-weight: 800;
        color: #ff6b1a;
        font-variant-numeric: tabular-nums;
    }
    .produk-price-old {
        font-size: 11px;
        color: #a8a29e;
        text-decoration: line-through;
        font-variant-numeric: tabular-nums;
    }
    .produk-disc {
        font-size: 10px;
        font-weight: 700;
        color: #ff6b1a;
        background: #fff7ed;
        border: 1px solid #fed7aa;
        border-radius: 9999px;
        padding: 1px 6px;
    }
    .produk-deadline {
        margin: 5px 0 0;
        font-size: 11px;
        color: #78716c;
    }
    .produk-deadline .habis {
        color: #ef4444;
        font-weight: 600;
    }
    .produk-stock-box {
        margin-top: 12px;
        background: #faf8f5;
        border-radius: 14px;
        padding: 10px 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .produk-stock-label {
        font-size: 10.5px;
        color: #a8a29e;
        margin: 0;
    }
    .produk-stock-val {
        margin: 1px 0 0;
        font-size: 13.5px;
        font-weight: 800;
        color: #1c1917;
    }
    .produk-stock-val span {
        font-size: 11px;
        font-weight: 400;
        color: #78716c;
    }
    .produk-stock-btns {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .btn-stok-minus {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        border: 1px solid #e7e5e4;
        background: #ffffff;
        color: #44403c;
        font-size: 16px;
        font-weight: 700;
        cursor: pointer;
        line-height: 1;
    }
    .btn-stok-minus:hover {
        background: #fafaf9;
    }
    .btn-stok-plus {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        border: 0;
        background: #009a5a;
        color: #ffffff;
        font-size: 16px;
        font-weight: 700;
        cursor: pointer;
        line-height: 1;
    }
    .btn-stok-plus:hover {
        background: #00824c;
    }
    .produk-actions {
        margin-top: 12px;
        padding-top: 11px;
        border-top: 1px solid #f5f5f4;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .btn-pill {
        border-radius: 9999px;
        border: 1px solid #e7e5e4;
        background: #ffffff;
        color: #44403c;
        padding: 6px 14px;
        font-size: 12px;
        font-weight: 600;
        font-family: inherit;
        cursor: pointer;
    }
    .btn-pill:hover {
        background: #fafaf9;
    }
    .btn-pill-hapus {
        border-color: #fecdd3;
        color: #f43f5e;
    }
    .btn-pill-hapus:hover {
        background: #fff1f2;
    }

    /* Modal Tambah / Edit Produk - identik dengan referensi */
    .modal-backdrop-custom {
        position: fixed;
        inset: 0;
        z-index: 60;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(28, 25, 23, 0.45);
        backdrop-filter: blur(2px);
    }
    .modal-backdrop-custom.is-open {
        display: flex;
    }
    .modal-panel-custom {
        width: 100%;
        max-width: 560px;
        max-height: 92vh;
        overflow-y: auto;
        border-radius: 24px;
        background: #ffffff;
        padding: 24px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
        border: 1px solid #f1ede6;
        font-family: inherit;
    }
    .modal-header-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 14px;
        border-bottom: 1px solid #f5f5f4;
    }
    .modal-title-custom {
        margin: 0;
        font-size: 21px;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #1c1917;
        line-height: 1.25;
    }
    .modal-subtitle-custom {
        margin: 4px 0 0;
        font-size: 12.5px;
        color: #78716c;
        line-height: 1.4;
    }
    .modal-close-btn {
        width: 36px;
        height: 36px;
        border-radius: 9999px;
        border: 1px solid #e7e5e4;
        background: #ffffff;
        color: #57534e;
        font-size: 19px;
        line-height: 1;
        cursor: pointer;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .modal-close-btn:hover {
        background: #fafaf9;
        color: #1c1917;
    }
    .modal-form-stack {
        margin-top: 18px;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .modal-two-col {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    @media (max-width: 540px) {
        .modal-two-col {
            grid-template-columns: 1fr;
        }
    }
    .modal-label {
        display: block;
        margin-bottom: 6px;
        font-size: 12.5px;
        font-weight: 700;
        color: #292524;
    }
    .modal-input {
        width: 100%;
        box-sizing: border-box;
        border-radius: 14px;
        border: 1px solid #e7e5e4;
        background: #ffffff;
        padding: 10px 14px;
        font-size: 13.5px;
        font-family: inherit;
        color: #1c1917;
        outline: none;
    }
    .modal-input::placeholder {
        color: #b8b2aa;
    }
    .modal-input:focus {
        border-color: #ff6b1a;
        box-shadow: 0 0 0 3px rgba(255, 107, 26, 0.12);
    }
    .diskon-box {
        border-radius: 18px;
        border: 1px solid #fed7aa;
        background: #fff7ed;
        padding: 16px;
    }
    .diskon-top-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .diskon-pill-input {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        border-radius: 12px;
        border: 1px solid #fdba74;
        background: #ffffff;
        padding: 5px 10px;
    }
    .diskon-pill-input input {
        width: 44px;
        border: 0;
        background: transparent;
        text-align: right;
        font-size: 14px;
        font-weight: 800;
        font-family: inherit;
        color: #ff6b1a;
        outline: none;
        font-variant-numeric: tabular-nums;
    }
    .diskon-range {
        width: 100%;
        margin-top: 10px;
        accent-color: #ff6b1a;
        cursor: pointer;
    }
    .simulasi-grid {
        margin-top: 12px;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    @media (max-width: 500px) {
        .simulasi-grid {
            grid-template-columns: 1fr;
        }
    }
    .simulasi-card {
        border-radius: 14px;
        border: 1px solid #f3e6d8;
        background: #ffffff;
        padding: 11px 14px;
    }
    .simulasi-label {
        margin: 0;
        font-size: 11px;
        font-weight: 500;
        color: #78716c;
    }
    .simulasi-val-orange {
        margin: 4px 0 0;
        font-size: 16px;
        font-weight: 800;
        color: #ff6b1a;
        font-variant-numeric: tabular-nums;
    }
    .simulasi-val-green {
        margin: 4px 0 0;
        font-size: 16px;
        font-weight: 800;
        color: #009a5a;
        font-variant-numeric: tabular-nums;
    }
    .simulasi-note {
        margin: 10px 0 0;
        font-size: 11.5px;
        color: #78716c;
    }
    .manual-price-wrap {
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid #fed7aa;
    }
    .modal-footer-row {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        padding-top: 6px;
    }
</style>

<div>
    <div class="produk-page-header">
        <div>
            <h1 class="produk-page-title">Paket Makanan Surplus</h1>
            <p class="produk-page-subtitle">
                Perbarui stok sepanjang hari. Anda dapat menentukan diskon secara fleksibel mulai dari {{ $minDiskon }}% hingga {{ $maxDiskon }}%.
            </p>
        </div>

        <button type="button" onclick="bukaModalTambahProduk()" class="btn-tambah-surplus">
            + Tambah Paket Surplus
        </button>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-[13px] font-medium text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-[13px] text-rose-800">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($produk->isEmpty())
        <div class="produk-card text-center">
            <p class="produk-name">Belum ada paket makanan surplus</p>
            <p class="produk-page-subtitle">Klik tombol <strong>+ Tambah Paket Surplus</strong> untuk mulai menjual.</p>
        </div>
    @else
        <div class="produk-grid">
            @foreach ($produk as $item)
                @php
                    $fotoSrc = filled($item->foto ?? null) ? $item->foto : $placeholderFoto;
                @endphp

                <div class="produk-card">
                    <div>
                        <div class="produk-top">
                            <div class="produk-thumb">
                                <img
                                    src="{{ $fotoSrc }}"
                                    alt="{{ $item->nama }}"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.src='{{ $placeholderFoto }}';"
                                >
                            </div>

                            <div class="produk-meta">
                                <h2 class="produk-name" title="{{ $item->nama }}">{{ $item->nama }}</h2>
                                <p class="produk-cat">{{ $item->kategori }}</p>

                                <div class="produk-price-row">
                                    <span class="produk-price">{{ $rp($item->harga_diskon) }}</span>
                                    <span class="produk-price-old">{{ $rp($item->harga_normal) }}</span>
                                    <span class="produk-disc">-{{ $item->persen_diskon }}%</span>
                                </div>

                                <p class="produk-deadline">
                                    Batas ambil {{ optional($item->batas_ambil)->format('H:i') }}
                                    · <span class="habis">{{ $item->sisa_label }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="produk-stock-box">
                            <div>
                                <p class="produk-stock-label">Sisa stok</p>
                                <p class="produk-stock-val">{{ $item->stok }} <span>porsi</span></p>
                            </div>

                            <div class="produk-stock-btns">
                                <form action="{{ route('mitra.produk.stok', $item->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="arah" value="kurang">
                                    <button type="submit" class="btn-stok-minus" aria-label="Kurangi stok">-</button>
                                </form>

                                <form action="{{ route('mitra.produk.stok', $item->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="arah" value="tambah">
                                    <button type="submit" class="btn-stok-plus" aria-label="Tambah stok">+</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="produk-actions">
                        <button type="button" onclick='bukaModalEditProduk(@json($item))' class="btn-pill">
                            Ubah
                        </button>

                        <form action="{{ route('mitra.produk.tayang', $item->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn-pill">
                                {{ $item->tayang ? 'Sembunyikan' : 'Tayangkan' }}
                            </button>
                        </form>

                        <form action="{{ route('mitra.produk.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus paket {{ addslashes($item->nama) }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-pill btn-pill-hapus">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- Modal Tambah / Edit Produk --}}
<div id="modalProduk" class="modal-backdrop-custom" onclick="if (event.target === this) tutupModalProduk();">
    <div class="modal-panel-custom">
        <div class="modal-header-row">
            <div>
                <h2 id="modalProdukJudul" class="modal-title-custom">Tambah Paket Surplus</h2>
                <p id="modalProdukSubjudul" class="modal-subtitle-custom">
                    Tentukan persentase diskon sesuai kebijakan toko Anda ({{ $minDiskon }}% – {{ $maxDiskon }}%).
                </p>
            </div>
            <button type="button" onclick="tutupModalProduk()" class="modal-close-btn" aria-label="Tutup modal">×</button>
        </div>

        <form id="formProduk" action="{{ route('mitra.produk.store') }}" method="POST" enctype="multipart/form-data" class="modal-form-stack">
            @csrf
            <input type="hidden" name="_method" id="formProdukMethod" value="POST">

            <div>
                <label class="modal-label" for="inputNama">Nama paket</label>
                <input
                    type="text"
                    name="nama"
                    id="inputNama"
                    required
                    maxlength="80"
                    placeholder="Contoh: Paket Roti Artisan Campur"
                    class="modal-input"
                >
            </div>

            <div class="modal-two-col">
                <div>
                    <label class="modal-label" for="inputKategori">Kategori</label>
                    <select name="kategori" id="inputKategori" required class="modal-input">
                        @foreach ($kategori as $slug => $label)
                            <option value="{{ $slug }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="modal-label" for="inputStok">Stok (porsi)</label>
                    <input type="number" name="stok" id="inputStok" required min="0" max="500" value="1" class="modal-input">
                </div>
            </div>

            <div class="modal-two-col">
                <div>
                    <label class="modal-label" for="inputHargaNormal">Harga normal (Rp)</label>
                    <input
                        type="number"
                        name="harga_normal"
                        id="inputHargaNormal"
                        required
                        min="1000"
                        max="1000000"
                        placeholder="60000"
                        oninput="hitungSimulasiDiskon(true)"
                        class="modal-input"
                    >
                </div>

                <div>
                    <label class="modal-label" for="inputBatasAmbil">Batas waktu ambil</label>
                    <input type="datetime-local" name="batas_ambil" id="inputBatasAmbil" required class="modal-input">
                </div>
            </div>

            <div class="diskon-box">
                <div class="diskon-top-row">
                    <label class="modal-label" style="margin-bottom:0;" for="inputDiskon">
                        Diskon surplus ({{ $minDiskon }}% – {{ $maxDiskon }}%)
                    </label>
                    <div class="diskon-pill-input">
                        <input
                            type="number"
                            name="persen_diskon"
                            id="inputDiskon"
                            required
                            min="{{ $minDiskon }}"
                            max="{{ $maxDiskon }}"
                            value="50"
                            oninput="sinkronSliderDariInput()"
                        >
                        <span style="font-size:12px;font-weight:600;color:#78716c;">%</span>
                    </div>
                </div>

                <input
                    type="range"
                    id="sliderDiskon"
                    min="{{ $minDiskon }}"
                    max="{{ $maxDiskon }}"
                    value="50"
                    oninput="sinkronInputDariSlider()"
                    class="diskon-range"
                >

                <div class="simulasi-grid">
                    <div class="simulasi-card">
                        <p class="simulasi-label">Harga jual surplus</p>
                        <p id="simulasiHargaJual" class="simulasi-val-orange">–</p>
                    </div>
                    <div class="simulasi-card">
                        <p class="simulasi-label">Pembeli hemat</p>
                        <p id="simulasiHemat" class="simulasi-val-green">–</p>
                    </div>
                </div>

                <p id="simulasiInfo" class="simulasi-note">
                    Isi harga normal untuk melihat simulasi harga jual.
                </p>

                <div class="manual-price-wrap">
                    <label class="modal-label" for="inputHargaJualManual">
                        Atau ketik harga jual yang diinginkan (opsional)
                    </label>
                    <input
                        type="number"
                        id="inputHargaJualManual"
                        min="0"
                        placeholder="Contoh: 24000 (atau 0 untuk gratis)"
                        oninput="hitungDiskonDariHargaJual()"
                        class="modal-input"
                    >
                </div>
            </div>

            <div>
                <label class="modal-label" for="inputFoto">
                    Foto paket <span style="font-weight:400;color:#a8a29e;">(opsional, JPG/PNG/WEBP maks. 2 MB)</span>
                </label>
                <input type="file" name="foto" id="inputFoto" accept="image/jpeg,image/png,image/webp" class="modal-input" style="padding:8px 12px;">
            </div>

            <label style="display:inline-flex;align-items:center;gap:10px;font-size:13px;font-weight:500;color:#44403c;cursor:pointer;">
                <input type="checkbox" name="tayang" id="inputTayang" value="1" checked style="width:16px;height:16px;accent-color:#ff6b1a;">
                Tayangkan langsung di katalog
            </label>

            <div class="modal-footer-row">
                <button type="button" onclick="tutupModalProduk()" class="btn-pill" style="padding:10px 20px;font-size:13px;">
                    Batal
                </button>
                <button type="submit" class="btn-tambah-surplus">
                    Simpan Paket
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const MIN_DISKON = {{ (int) $minDiskon }};
    const MAX_DISKON = {{ (int) $maxDiskon }};

    function formatRupiah(angka) {
        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
    }

    function clampDiskon(val) {
        const n = parseInt(val, 10);
        if (Number.isNaN(n)) return Math.min(MAX_DISKON, Math.max(MIN_DISKON, 50));
        return Math.min(MAX_DISKON, Math.max(MIN_DISKON, n));
    }

    function sinkronSliderDariInput() {
        const input = document.getElementById('inputDiskon');
        const slider = document.getElementById('sliderDiskon');
        const val = clampDiskon(input.value);
        input.value = val;
        slider.value = val;
        hitungSimulasiDiskon(true);
    }

    function sinkronInputDariSlider() {
        const input = document.getElementById('inputDiskon');
        const slider = document.getElementById('sliderDiskon');
        input.value = slider.value;
        hitungSimulasiDiskon(true);
    }

    function hitungSimulasiDiskon(clearManual = false) {
        const normal = parseFloat(document.getElementById('inputHargaNormal').value || '0');
        const diskon = clampDiskon(document.getElementById('inputDiskon').value);
        const hargaJualEl = document.getElementById('simulasiHargaJual');
        const hematEl = document.getElementById('simulasiHemat');
        const infoEl = document.getElementById('simulasiInfo');
        const manualEl = document.getElementById('inputHargaJualManual');

        if (clearManual && manualEl) {
            manualEl.value = '';
        }

        if (!normal || normal <= 0) {
            hargaJualEl.textContent = '–';
            hematEl.textContent = '–';
            infoEl.textContent = 'Isi harga normal untuk melihat simulasi harga jual.';
            return;
        }

        const hemat = Math.round(normal * (diskon / 100));
        const hargaJual = Math.max(0, normal - hemat);
        hargaJualEl.textContent = formatRupiah(hargaJual);
        hematEl.textContent = formatRupiah(hemat);
        infoEl.textContent = `Potongan ${diskon}% dari ${formatRupiah(normal)}.`;
    }

    function hitungDiskonDariHargaJual() {
        const normal = parseFloat(document.getElementById('inputHargaNormal').value || '0');
        const manualVal = document.getElementById('inputHargaJualManual').value;
        if (manualVal === '' || !normal || normal <= 0) {
            hitungSimulasiDiskon(false);
            return;
        }
        const jual = Math.max(0, Math.min(normal, parseFloat(manualVal)));
        const persen = clampDiskon(Math.round(((normal - jual) / normal) * 100));
        document.getElementById('inputDiskon').value = persen;
        document.getElementById('sliderDiskon').value = persen;

        const hemat = Math.round(normal - jual);
        document.getElementById('simulasiHargaJual').textContent = formatRupiah(jual);
        document.getElementById('simulasiHemat').textContent = formatRupiah(hemat);
        document.getElementById('simulasiInfo').textContent = `Harga jual manual disetel ke ${formatRupiah(jual)} (setara ${persen}%).`;
    }

    function defaultBatasAmbil() {
        const now = new Date();
        now.setHours(21, 0, 0, 0);
        const pad = (n) => String(n).padStart(2, '0');
        return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
    }

    function bukaModalTambahProduk() {
        const modal = document.getElementById('modalProduk');
        document.getElementById('modalProdukJudul').textContent = 'Tambah Paket Surplus';
        document.getElementById('formProduk').action = "{{ route('mitra.produk.store') }}";
        document.getElementById('formProdukMethod').value = 'POST';
        document.getElementById('inputNama').value = '';
        document.getElementById('inputStok').value = 1;
        document.getElementById('inputHargaNormal').value = '';
        document.getElementById('inputHargaJualManual').value = '';
        document.getElementById('inputBatasAmbil').value = defaultBatasAmbil();
        const awalDiskon = clampDiskon(50);
        document.getElementById('inputDiskon').value = awalDiskon;
        document.getElementById('sliderDiskon').value = awalDiskon;
        document.getElementById('inputTayang').checked = true;
        hitungSimulasiDiskon(false);
        modal.classList.add('is-open');
    }

    function bukaModalEditProduk(item) {
        const modal = document.getElementById('modalProduk');
        document.getElementById('modalProdukJudul').textContent = 'Ubah Paket Surplus';
        document.getElementById('formProduk').action = `/mitra/produk/${item.id}`;
        document.getElementById('formProdukMethod').value = 'PUT';
        document.getElementById('inputNama').value = item.nama ?? '';
        document.getElementById('inputKategori').value = item.kategori_slug ?? 'roti-pastry';
        document.getElementById('inputStok').value = item.stok ?? 0;
        document.getElementById('inputHargaNormal').value = item.harga_normal ?? '';
        document.getElementById('inputHargaJualManual').value = '';
        document.getElementById('inputBatasAmbil').value = item.batas_ambil ? String(item.batas_ambil).slice(0, 16) : defaultBatasAmbil();
        const diskon = clampDiskon(item.persen_diskon ?? 50);
        document.getElementById('inputDiskon').value = diskon;
        document.getElementById('sliderDiskon').value = diskon;
        document.getElementById('inputTayang').checked = Boolean(item.tayang);
        hitungSimulasiDiskon(false);
        modal.classList.add('is-open');
    }

    function tutupModalProduk() {
        document.getElementById('modalProduk').classList.remove('is-open');
    }
</script>
@endsection
