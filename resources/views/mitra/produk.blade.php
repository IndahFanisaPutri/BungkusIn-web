@extends('layouts.mitra')

@section('title', 'Produk & Stok Surplus')

@php
    $placeholderFoto = asset('images/hero-food.jpg');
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
        gap: 6px;
        border: 0;
        border-radius: 9999px;
        background: #ff6b1a;
        color: #ffffff;
        padding: 10px 18px;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(255, 107, 26, 0.22);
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
    }
    .produk-price-old {
        font-size: 11px;
        color: #a8a29e;
        text-decoration: line-through;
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
        padding: 5px 11px;
        font-size: 11px;
        font-weight: 600;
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
</style>

<div>
    <div class="produk-page-header">
        <div>
            <h1 class="produk-page-title">Paket Makanan Surplus</h1>
            <p class="produk-page-subtitle">
                Perbarui stok sepanjang hari. Anda dapat menentukan diskon secara fleksibel mulai dari {{ \App\Models\Product::MIN_DISCOUNT }}% hingga {{ \App\Models\Product::MAX_DISCOUNT }}%.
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
<div id="modalProduk" class="fixed inset-0 z-50 hidden items-center justify-center bg-stone-900/40 p-4">
    <div class="w-full max-w-lg rounded-[24px] border border-stone-200 bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between border-b border-stone-100 pb-3">
            <h2 id="modalProdukJudul" class="text-[18px] font-extrabold text-stone-900">Tambah Paket Surplus</h2>
            <button type="button" onclick="tutupModalProduk()" class="text-stone-400 hover:text-stone-600">✕</button>
        </div>

        <form id="formProduk" action="{{ route('mitra.produk.store') }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="formProdukMethod" value="POST">

            <div>
                <label class="mb-1 block text-[12.5px] font-semibold text-stone-700">Nama Paket</label>
                <input type="text" name="nama" id="inputNama" required maxlength="80" class="w-full rounded-2xl border border-stone-200 px-3.5 py-2.5 text-[13.5px]">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-[12.5px] font-semibold text-stone-700">Kategori</label>
                    <select name="kategori" id="inputKategori" required class="w-full rounded-2xl border border-stone-200 px-3.5 py-2.5 text-[13.5px]">
                        @foreach ($kategori as $slug => $label)
                            <option value="{{ $slug }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-[12.5px] font-semibold text-stone-700">Stok</label>
                    <input type="number" name="stok" id="inputStok" required min="0" max="500" value="5" class="w-full rounded-2xl border border-stone-200 px-3.5 py-2.5 text-[13.5px]">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-[12.5px] font-semibold text-stone-700">Harga Normal (Rp)</label>
                    <input type="number" name="harga_normal" id="inputHargaNormal" required min="5000" max="1000000" class="w-full rounded-2xl border border-stone-200 px-3.5 py-2.5 text-[13.5px]">
                </div>

                <div>
                    <label class="mb-1 block text-[12.5px] font-semibold text-stone-700">Diskon (%)</label>
                    <input type="number" name="persen_diskon" id="inputDiskon" required min="{{ \App\Models\Product::MIN_DISCOUNT }}" max="{{ \App\Models\Product::MAX_DISCOUNT }}" value="38" class="w-full rounded-2xl border border-stone-200 px-3.5 py-2.5 text-[13.5px]">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-[12.5px] font-semibold text-stone-700">Batas Waktu Ambil</label>
                <input type="datetime-local" name="batas_ambil" id="inputBatasAmbil" required class="w-full rounded-2xl border border-stone-200 px-3.5 py-2.5 text-[13.5px]">
            </div>

            <div>
                <label class="mb-1 block text-[12.5px] font-semibold text-stone-700">Foto Produk (JPG, PNG, WEBP, maks 2 MB)</label>
                <input type="file" name="foto" id="inputFoto" accept="image/jpeg,image/png,image/webp" class="w-full rounded-2xl border border-stone-200 px-3.5 py-2 text-[13px]">
            </div>

            <label class="inline-flex items-center gap-2 text-[13px] text-stone-700">
                <input type="checkbox" name="tayang" id="inputTayang" value="1" checked>
                Tayangkan langsung di katalog
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModalProduk()" class="btn-pill">Batal</button>
                <button type="submit" class="btn-tambah-surplus">Simpan Paket</button>
            </div>
        </form>
    </div>
</div>

<script>
    function bukaModalTambahProduk() {
        const modal = document.getElementById('modalProduk');
        document.getElementById('modalProdukJudul').textContent = 'Tambah Paket Surplus';
        document.getElementById('formProduk').action = "{{ route('mitra.produk.store') }}";
        document.getElementById('formProdukMethod').value = 'POST';
        document.getElementById('inputNama').value = '';
        document.getElementById('inputStok').value = 5;
        document.getElementById('inputHargaNormal').value = '';
        document.getElementById('inputDiskon').value = 38;
        document.getElementById('inputTayang').checked = true;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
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
        document.getElementById('inputDiskon').value = item.persen_diskon ?? 38;
        document.getElementById('inputTayang').checked = Boolean(item.tayang);
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function tutupModalProduk() {
        const modal = document.getElementById('modalProduk');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endsection
