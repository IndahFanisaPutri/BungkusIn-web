@extends('layouts.mitra')

@section('title', 'Produk & Stok Surplus')

@php
    $placeholderFoto = asset('images/hero-food.jpg');
@endphp

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-[22px] font-extrabold tracking-tight text-stone-900">Paket Makanan Surplus</h1>
            <p class="mt-0.5 text-[13px] text-stone-500">
                Perbarui stok sepanjang hari. Anda dapat menentukan diskon secara fleksibel mulai dari {{ \App\Models\Product::MIN_DISCOUNT }}% hingga {{ \App\Models\Product::MAX_DISCOUNT }}%.
            </p>
        </div>

        <button
            type="button"
            onclick="bukaModalTambahProduk()"
            class="inline-flex items-center gap-1.5 rounded-full bg-[#FF6B1A] px-5 py-2.5 text-[13px] font-semibold text-white shadow-xs transition hover:bg-[#EA580C]"
        >
            + Tambah Paket Surplus
        </button>
    </div>

    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-[13px] font-medium text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-[13px] text-rose-800">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($produk->isEmpty())
        <div class="rounded-[24px] border border-dashed border-stone-200 bg-white p-10 text-center shadow-[0_8px_24px_rgba(15,23,42,0.04)]">
            <p class="text-[15px] font-bold text-stone-700">Belum ada paket makanan surplus</p>
            <p class="mt-1 text-[13px] text-stone-500">Klik tombol <strong>+ Tambah Paket Surplus</strong> untuk mulai menjual.</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach ($produk as $item)
                @php
                    $fotoSrc = filled($item->foto ?? null) ? $item->foto : $placeholderFoto;
                @endphp

                <div class="flex flex-col justify-between rounded-[24px] border border-stone-200/80 bg-white p-6 shadow-[0_8px_24px_rgba(15,23,42,0.04)]">
                    <div>
                        <div class="flex items-start gap-4">
                            <div class="h-24 w-24 shrink-0 overflow-hidden rounded-2xl bg-stone-100">
                                <img
                                    src="{{ $fotoSrc }}"
                                    alt="{{ $item->nama }}"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                    onerror="this.onerror=null;this.src='{{ $placeholderFoto }}';"
                                >
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <h2 class="truncate text-[17px] font-bold leading-snug text-stone-900">
                                        {{ $item->nama }}
                                    </h2>
                                    @if (! $item->tayang)
                                        <span class="shrink-0 rounded-full bg-stone-100 px-2.5 py-0.5 text-[11px] font-medium text-stone-600">
                                            Tersembunyi
                                        </span>
                                    @endif
                                </div>

                                <p class="mt-0.5 text-[12.5px] font-medium text-stone-500">
                                    {{ $item->kategori }}
                                </p>

                                <div class="mt-2.5 flex flex-wrap items-baseline gap-2">
                                    <span class="text-[18px] font-extrabold tracking-tight text-[#FF6B1A]">
                                        {{ $rp($item->harga_diskon) }}
                                    </span>
                                    <span class="text-[12px] text-stone-400 line-through">
                                        {{ $rp($item->harga_normal) }}
                                    </span>
                                    <span class="rounded-full border border-orange-200/70 bg-orange-50 px-2 py-0.5 text-[11px] font-semibold text-[#FF6B1A]">
                                        -{{ $item->persen_diskon }}%
                                    </span>
                                </div>

                                <p class="mt-1.5 text-[12px] text-stone-500">
                                    Batas ambil {{ optional($item->batas_ambil)->format('H:i') }}
                                    · <span class="font-semibold text-rose-500">{{ $item->sisa_label }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="mt-5 flex items-center justify-between rounded-2xl bg-[#FAF8F5] px-4 py-3.5">
                            <div>
                                <p class="text-[11px] font-medium text-stone-400">Sisa stok</p>
                                <p class="mt-0.5 text-[15px] font-extrabold text-stone-900">
                                    {{ $item->stok }}
                                    <span class="text-[12px] font-normal text-stone-500">porsi</span>
                                </p>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <form action="{{ route('mitra.produk.stok', $item->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="arah" value="kurang">
                                    <button
                                        type="submit"
                                        class="flex h-10 w-10 items-center justify-center rounded-xl border border-stone-200/90 bg-white text-base font-semibold text-stone-700 shadow-2xs transition hover:bg-stone-50"
                                        aria-label="Kurangi stok"
                                    >-</button>
                                </form>

                                <form action="{{ route('mitra.produk.stok', $item->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="arah" value="tambah">
                                    <button
                                        type="submit"
                                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#009A5A] text-base font-semibold text-white shadow-2xs transition hover:bg-[#00824C]"
                                        aria-label="Tambah stok"
                                    >+</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-2.5 border-t border-stone-100 pt-4">
                        <button
                            type="button"
                            onclick='bukaModalEditProduk(@json($item))'
                            class="rounded-full border border-stone-200/90 bg-white px-4 py-1.5 text-[12.5px] font-semibold text-stone-700 transition hover:bg-stone-50"
                        >
                            Ubah
                        </button>

                        <form action="{{ route('mitra.produk.tayang', $item->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                class="rounded-full border border-stone-200/90 bg-white px-4 py-1.5 text-[12.5px] font-semibold text-stone-700 transition hover:bg-stone-50"
                            >
                                {{ $item->tayang ? 'Sembunyikan' : 'Tayangkan' }}
                            </button>
                        </form>

                        <form action="{{ route('mitra.produk.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus paket {{ addslashes($item->nama) }}?');">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="rounded-full border border-rose-200 bg-white px-4 py-1.5 text-[12.5px] font-semibold text-rose-500 transition hover:bg-rose-50"
                            >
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
<div id="modalProduk" class="fixed inset-0 z-50 hidden items-center justify-center bg-stone-900/40 p-4 backdrop-blur-[1px]">
    <div class="w-full max-w-lg rounded-[24px] border border-stone-200/80 bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between border-b border-stone-100 pb-3">
            <h2 id="modalProdukJudul" class="text-[18px] font-extrabold text-stone-900">Tambah Paket Surplus</h2>
            <button type="button" onclick="tutupModalProduk()" class="text-stone-400 hover:text-stone-600">✕</button>
        </div>

        <form id="formProduk" action="{{ route('mitra.produk.store') }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="formProdukMethod" value="POST">

            <div>
                <label class="mb-1 block text-[12.5px] font-semibold text-stone-700">Nama Paket</label>
                <input type="text" name="nama" id="inputNama" required maxlength="80" class="w-full rounded-2xl border border-stone-200 px-3.5 py-2.5 text-[13.5px] focus:border-[#FF6B1A] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-[12.5px] font-semibold text-stone-700">Kategori</label>
                    <select name="kategori" id="inputKategori" required class="w-full rounded-2xl border border-stone-200 px-3.5 py-2.5 text-[13.5px] focus:border-[#FF6B1A] focus:outline-none">
                        @foreach ($kategori as $slug => $label)
                            <option value="{{ $slug }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-[12.5px] font-semibold text-stone-700">Stok</label>
                    <input type="number" name="stok" id="inputStok" required min="0" max="500" value="5" class="w-full rounded-2xl border border-stone-200 px-3.5 py-2.5 text-[13.5px] focus:border-[#FF6B1A] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-[12.5px] font-semibold text-stone-700">Harga Normal (Rp)</label>
                    <input type="number" name="harga_normal" id="inputHargaNormal" required min="5000" max="1000000" class="w-full rounded-2xl border border-stone-200 px-3.5 py-2.5 text-[13.5px] focus:border-[#FF6B1A] focus:outline-none">
                </div>

                <div>
                    <label class="mb-1 block text-[12.5px] font-semibold text-stone-700">Diskon (%)</label>
                    <input type="number" name="persen_diskon" id="inputDiskon" required min="{{ \App\Models\Product::MIN_DISCOUNT }}" max="{{ \App\Models\Product::MAX_DISCOUNT }}" value="38" class="w-full rounded-2xl border border-stone-200 px-3.5 py-2.5 text-[13.5px] focus:border-[#FF6B1A] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-[12.5px] font-semibold text-stone-700">Batas Waktu Ambil</label>
                <input type="datetime-local" name="batas_ambil" id="inputBatasAmbil" required class="w-full rounded-2xl border border-stone-200 px-3.5 py-2.5 text-[13.5px] focus:border-[#FF6B1A] focus:outline-none">
            </div>

            <div>
                <label class="mb-1 block text-[12.5px] font-semibold text-stone-700">Foto Produk (JPG, PNG, WEBP, maks 2 MB)</label>
                <input type="file" name="foto" id="inputFoto" accept="image/jpeg,image/png,image/webp" class="w-full rounded-2xl border border-stone-200 px-3.5 py-2 text-[13px]">
            </div>

            <label class="inline-flex items-center gap-2 text-[13px] text-stone-700">
                <input type="checkbox" name="tayang" id="inputTayang" value="1" checked class="rounded border-stone-300 text-[#FF6B1A]">
                Tayangkan langsung di katalog
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModalProduk()" class="rounded-full border border-stone-200 px-5 py-2 text-[13px] font-semibold text-stone-700 hover:bg-stone-50">
                    Batal
                </button>
                <button type="submit" class="rounded-full bg-[#FF6B1A] px-5 py-2 text-[13px] font-semibold text-white hover:bg-[#EA580C]">
                    Simpan Paket
                </button>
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
