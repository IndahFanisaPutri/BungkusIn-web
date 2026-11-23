{{--
    Dipakai oleh create & edit.
    Variabel: $action, $categories, $product (opsional, hanya saat edit)
--}}
@php
    $product = $product ?? null;
    $input   = 'w-full rounded-xl border border-[#E3D8C6] bg-[#FDF5E9] px-3.5 py-2.5 text-[15px] placeholder-stone-400 transition focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/15';
    $label   = 'mb-1.5 block text-sm font-medium text-stone-800';
    $percent = (int) old('discount_percent', $product->discount_percent ?? 60);
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @if ($product) @method('PUT') @endif

    @if ($errors->any())
        <div role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-0.5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="name" class="{{ $label }}">Nama produk</label>
            <input id="name" name="name" type="text" required maxlength="255" value="{{ old('name', $product->name ?? '') }}"
                   placeholder="Contoh: Paket Roti Tawar & Roti Manis" class="{{ $input }}">
        </div>

        <div>
            <label for="category_id" class="{{ $label }}">Kategori</label>
            <select id="category_id" name="category_id" required class="{{ $input }}">
                <option value="">Pilih kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id ?? '') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="stock" class="{{ $label }}">Stok sisa hari ini</label>
            <input id="stock" name="stock" type="number" min="0" max="10000" required value="{{ old('stock', $product->stock ?? 1) }}" class="{{ $input }}">
        </div>

        <div class="sm:col-span-2">
            <label for="description" class="{{ $label }}">Deskripsi <span class="font-normal text-stone-400">(opsional)</span></label>
            <textarea id="description" name="description" rows="3" maxlength="1000"
                      placeholder="Isi paket, waktu dibuat, catatan alergen, dll." class="{{ $input }}">{{ old('description', $product->description ?? '') }}</textarea>
        </div>

        <div>
            <label for="original_price" class="{{ $label }}">Harga asli (Rp)</label>
            <input id="original_price" name="original_price" type="number" min="1000" step="500" required
                   value="{{ old('original_price', $product->original_price ?? '') }}" placeholder="60000" class="{{ $input }}">
        </div>

        <div>
            <label for="discount_percent" class="{{ $label }}">
                Diskon surplus: <span id="percent_label" class="font-bold text-orange-600">{{ $percent }}%</span>
            </label>
            <input id="discount_percent" name="discount_percent" type="range" min="50" max="70" step="1" value="{{ $percent }}"
                   class="mt-2 w-full accent-orange-600">
            <p class="mt-1 text-xs text-stone-500">Rentang diskon 50% – 70%.</p>
        </div>

        {{-- Pratinjau harga surplus (dihitung ulang oleh server saat disimpan) --}}
        <div class="sm:col-span-2 rounded-2xl border border-orange-200 bg-orange-50 px-4 py-3">
            <p class="text-sm text-stone-600">Harga surplus yang dilihat pembeli</p>
            <p id="price_preview" class="text-2xl font-bold text-orange-600">—</p>
        </div>

        <div class="sm:col-span-2">
            <label for="image" class="{{ $label }}">Foto produk <span class="font-normal text-stone-400">(JPG/PNG/WEBP, maks. 2 MB)</span></label>

            @if ($product && $product->image_url)
                <div class="mb-3 flex items-center gap-4">
                    <img src="{{ $product->image_url }}" alt="Foto saat ini" class="h-20 w-20 rounded-2xl object-cover">
                    <label class="flex items-center gap-2 text-sm text-stone-600">
                        <input type="checkbox" name="remove_image" value="1" class="rounded border-stone-300 text-orange-600 focus:ring-orange-500">
                        Hapus foto ini
                    </label>
                </div>
            @endif

            <input id="image" name="image" type="file" accept="image/png,image/jpeg,image/webp"
                   class="block w-full text-sm text-stone-600 file:mr-4 file:rounded-full file:border-0 file:bg-orange-100 file:px-4 file:py-2 file:font-medium file:text-orange-700 hover:file:bg-orange-200">
        </div>

        <div class="sm:col-span-2">
            {{-- Hidden 0 memastikan nilai terkirim saat checkbox tidak dicentang --}}
            <input type="hidden" name="is_available" value="0">
            <label class="flex items-center gap-2.5 text-sm text-stone-700">
                <input type="checkbox" name="is_available" value="1" @checked(old('is_available', $product->is_available ?? true))
                       class="h-[18px] w-[18px] rounded-md border-stone-300 text-orange-600 focus:ring-orange-500">
                Tampilkan produk di katalog (aktif)
            </label>
        </div>
    </div>

    <div class="flex items-center gap-3 border-t border-stone-100 pt-5">
        <button type="submit"
                class="rounded-full bg-orange-600 px-7 py-2.5 font-medium text-white shadow-lg shadow-orange-600/25 transition hover:bg-orange-700">
            {{ $product ? 'Simpan Perubahan' : 'Simpan Produk' }}
        </button>
        <a href="{{ route('merchant.products.index') }}" class="px-3 py-2.5 text-stone-600 hover:text-orange-600">Batal</a>
    </div>
</form>

@push('scripts')
<script>
    (function () {
        const price = document.getElementById('original_price');
        const percent = document.getElementById('discount_percent');
        const label = document.getElementById('percent_label');
        const preview = document.getElementById('price_preview');

        function update() {
            const p = parseInt(price.value, 10) || 0;
            const d = parseInt(percent.value, 10);
            label.textContent = d + '%';
            // Rumus sama dengan Product::calculateDiscountPrice() (dibulatkan ke Rp100 terdekat)
            const result = Math.max(0, Math.round(p * (100 - d) / 100 / 100) * 100);
            preview.textContent = p > 0 ? 'Rp ' + result.toLocaleString('id-ID') : '—';
        }

        price.addEventListener('input', update);
        percent.addEventListener('input', update);
        update();
    })();
</script>
@endpush
