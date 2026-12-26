@extends('layouts.mitra')

@section('title', 'Produk & Stok Surplus')

@php
    $placeholderFoto = asset('images/placeholder-product.png');
@endphp

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Paket Makanan Surplus</h1>
            <p class="text-sm text-slate-500">
                Perbarui stok sepanjang hari. Anda dapat menentukan diskon secara fleksibel mulai dari {{ \App\Models\Product::MIN_DISCOUNT }}% hingga {{ \App\Models\Product::MAX_DISCOUNT }}%.
            </p>
        </div>

        <button
            type="button"
            onclick="bukaModalTambahProduk()"
            class="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600"
        >
            + Tambah Paket Surplus
        </button>
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($produk->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-base font-semibold text-slate-700">Belum ada paket makanan surplus</p>
            <p class="mt-1 text-sm text-slate-500">Klik tombol <strong>+ Tambah Paket Surplus</strong> untuk mulai menjual.</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($produk as $item)
                @php
                    $fotoSrc = filled($item->foto ?? null) ? $item->foto : $placeholderFoto;
                @endphp

                <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start gap-4">
                        <div class="relative h-24 w-24 shrink-0 overflow-hidden rounded-xl border border-slate-100 bg-slate-100">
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
                                <h2 class="truncate text-base font-bold text-slate-900">{{ $item->nama }}</h2>
                                @if (! $item->tayang)
                                    <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                        Tersembunyi
                                    </span>
                                @endif
                            </div>

                            <p class="text-xs text-slate-500">{{ $item->kategori }}</p>

                            <div class="mt-2 flex flex-wrap items-baseline gap-2">
                                <span class="text-lg font-extrabold text-orange-600">
                                    {{ $rp($item->harga_diskon) }}
                                </span>
                                <span class="text-xs text-slate-400 line-through">
                                    {{ $rp($item->harga_normal) }}
                                </span>
                                <span class="rounded-md bg-orange-50 px-1.5 py-0.5 text-xs font-semibold text-orange-600">
                                    -{{ $item->persen_diskon }}%
                                </span>
                            </div>

                            <p class="mt-1 text-xs text-slate-500">
                                Batas ambil {{ optional($item->batas_ambil)->format('H:i') }}
                                · <span class="font-medium text-rose-600">{{ $item->sisa_label }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                        <div>
                            <p class="text-[11px] font-medium text-slate-500">Sisa stok</p>
                            <p class="text-sm font-bold text-slate-900">{{ $item->stok }} <span class="font-normal text-slate-500">porsi</span></p>
                        </div>

                        <div class="flex items-center gap-2">
                            <form action="{{ route('mitra.produk.stok', $item->id) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="arah" value="kurang">
                                <button
                                    type="submit"
                                    class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 bg-white text-base font-bold text-slate-700 hover:bg-slate-100"
                                    aria-label="Kurangi stok"
                                >-</button>
                            </form>

                            <form action="{{ route('mitra.produk.stok', $item->id) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="arah" value="tambah">
                                <button
                                    type="submit"
                                    class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-500 text-base font-bold text-white hover:bg-emerald-600"
                                    aria-label="Tambah stok"
                                >+</button>
                            </form>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            onclick='bukaModalEditProduk(@json($item))'
                            class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Ubah
                        </button>

                        <form action="{{ route('mitra.produk.tayang', $item->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                {{ $item->tayang ? 'Sembunyikan' : 'Tayangkan' }}
                            </button>
                        </form>

                        <form action="{{ route('mitra.produk.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus paket {{ addslashes($item->nama) }}?');">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50"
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
<div id="modalProduk" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h2 id="modalProdukJudul" class="text-lg font-bold text-slate-900">Tambah Paket Surplus</h2>
            <button type="button" onclick="tutupModalProduk()" class="text-slate-400 hover:text-slate-600">✕</button>
        </div>

        <form id="formProduk" action="{{ route('mitra.produk.store') }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="formProdukMethod" value="POST">

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Paket</label>
                <input type="text" name="nama" id="inputNama" required maxlength="80" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Kategori</label>
                    <select name="kategori" id="inputKategori" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($kategori as $slug => $label)
                            <option value="{{ $slug }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Stok</label>
                    <input type="number" name="stok" id="inputStok" required min="0" max="500" value="5" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Harga Normal (Rp)</label>
                    <input type="number" name="harga_normal" id="inputHargaNormal" required min="5000" max="1000000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Diskon (%)</label>
                    <input type="number" name="persen_diskon" id="inputDiskon" required min="{{ \App\Models\Product::MIN_DISCOUNT }}" max="{{ \App\Models\Product::MAX_DISCOUNT }}" value="38" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Batas Waktu Ambil</label>
                <input type="datetime-local" name="batas_ambil" id="inputBatasAmbil" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Foto Produk (JPG, PNG, WEBP, maks 2 MB)</label>
                <input type="file" name="foto" id="inputFoto" accept="image/jpeg,image/png,image/webp" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="tayang" id="inputTayang" value="1" checked class="rounded border-slate-300 text-orange-500">
                Tayangkan langsung di katalog
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModalProduk()" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">
                    Batal
                </button>
                <button type="submit" class="rounded-xl bg-orange-500 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-600">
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
