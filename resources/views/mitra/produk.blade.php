@extends('layouts.mitra')
@section('title', 'Produk & Stok Surplus')
@section('page_title', 'Produk & Stok Surplus')

@section('content')
    @php
        $input = 'w-full rounded-2xl border border-stone-200 bg-[#FDF5E9] px-4 py-2.5 text-[15px] placeholder:text-stone-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/15';
        $label = 'mb-1.5 block text-sm font-medium text-stone-800';
        $bukaLagi = $errors->any() && old('_form') === 'produk';
        $modeEdit = old('_method') === 'PUT';
        $waktuSekarang = \App\Models\Product::currentTime();
        $defaultBatas = $waktuSekarang->copy()->setTime(21, 0)->format('Y-m-d\TH:i');
        $minDiskon = \App\Models\Product::MIN_DISCOUNT;
        $maxDiskon = \App\Models\Product::MAX_DISCOUNT;
    @endphp

    <style>
        #dlg-produk {
            margin: auto;
            width: calc(100% - 1.5rem);
            max-width: 32rem;
            border-radius: 1.5rem;
            border: 1px solid #e7e5e4;
            background: #ffffff;
            padding: 0;
            box-shadow: 0 20px 50px rgba(28, 25, 23, 0.22);
        }
        #dlg-produk::backdrop {
            background: rgba(28, 25, 23, 0.5);
        }
        .mitra-btn-minus {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 1rem;
            border: 1px solid #e7e5e4;
            background: #ffffff;
            color: #44403c;
            font-size: 1.25rem;
            line-height: 1;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            cursor: pointer;
        }
        .mitra-btn-minus:hover:not(:disabled) {
            border-color: #fdba74;
            color: #ea580c;
        }
        .mitra-btn-minus:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }
        .mitra-btn-plus {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 1rem;
            border: 0;
            background: #059669;
            color: #ffffff;
            font-size: 1.25rem;
            line-height: 1;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
            cursor: pointer;
        }
        .mitra-btn-plus:hover:not(:disabled) {
            background: #047857;
        }
        .mitra-pill-btn {
            display: inline-flex;
            align-items: center;
            min-height: 2.25rem;
            border-radius: 1rem;
            border: 1px solid #e7e5e4;
            background: #ffffff;
            padding: 0.375rem 0.875rem;
            font-size: 0.875rem;
            font-weight: 500;
            color: #44403c;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            cursor: pointer;
        }
        .mitra-pill-btn:hover {
            border-color: #fdba74;
            color: #ea580c;
        }
        .mitra-pill-btn-danger {
            border-color: #fecdd3;
            color: #e11d48;
        }
        .mitra-pill-btn-danger:hover {
            background: #fff1f2;
            border-color: #fda4af;
        }
    </style>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-stone-900">Paket Makanan Surplus</h2>
            <p class="text-sm text-stone-500">Perbarui stok sepanjang hari. Anda dapat menentukan diskon secara fleksibel mulai dari {{ $minDiskon }}% hingga {{ $maxDiskon }}%.</p>
        </div>
        <button type="button" id="btn-tambah"
                class="inline-flex min-h-9 shrink-0 items-center justify-center rounded-xl bg-orange-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-700">
            + Tambah Paket Surplus
        </button>
    </div>

    {{-- ====== GRID PRODUK ====== --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($produk as $p)
            @php
                $status = ! $p->tayang ? ['Nonaktif', 'stone'] : ($p->stok === 0 ? ['Stok Habis', 'red'] : ['Tayang', 'emerald']);
                $targetCountdown = $p->batas_efektif ?? $p->batas_ambil;
            @endphp
            <article class="flex flex-col rounded-3xl border border-stone-200 bg-white p-5 shadow-sm {{ $p->tayang ? '' : 'opacity-75' }}">
                <div class="flex items-stretch gap-4">
                    @if ($p->foto)
                        <img src="{{ $p->foto }}" alt="{{ $p->nama }}" loading="lazy"
                             class="h-28 w-28 shrink-0 rounded-2xl object-cover">
                    @else
                        <span class="grid h-28 w-28 shrink-0 place-items-center rounded-2xl bg-orange-50 text-xl font-bold text-orange-600" aria-hidden="true">
                            {{ Str::upper(Str::substr($p->nama, 0, 2)) }}
                        </span>
                    @endif

                    <div class="flex min-w-0 flex-1 flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="line-clamp-2 text-lg font-bold leading-snug text-stone-900 sm:text-[19px]">{{ $p->nama }}</h3>
                                <x-badge :tone="$status[1]" class="shrink-0">{{ $status[0] }}</x-badge>
                            </div>
                            <p class="mt-0.5 text-xs text-stone-500">{{ $p->kategori }}</p>
                        </div>

                        <div class="mt-2">
                            <div class="flex flex-wrap items-baseline gap-1.5">
                                @if ($p->persen_diskon >= 100 || $p->harga_diskon === 0)
                                    <span class="text-xl font-bold text-emerald-600">Gratis</span>
                                    <span class="text-xs text-stone-400 line-through">{{ $rp($p->harga_normal) }}</span>
                                    <x-badge tone="emerald">-{{ $p->persen_diskon }}%</x-badge>
                                @elseif ($p->persen_diskon > 0)
                                    <span class="text-xl font-bold text-orange-600">{{ $rp($p->harga_diskon) }}</span>
                                    <span class="text-xs text-stone-400 line-through">{{ $rp($p->harga_normal) }}</span>
                                    <x-badge tone="orange">-{{ $p->persen_diskon }}%</x-badge>
                                @else
                                    <span class="text-xl font-bold text-stone-900">{{ $rp($p->harga_normal) }}</span>
                                    <x-badge tone="stone">Normal</x-badge>
                                @endif
                            </div>

                            <p class="mt-1.5 text-xs text-stone-600">
                                Batas ambil {{ $targetCountdown->format('H:i') }} ·
                                <span class="font-medium {{ $targetCountdown->lte($waktuSekarang) ? 'text-red-600' : 'text-orange-600' }}"
                                      data-countdown="{{ $targetCountdown->timestamp * 1000 }}">
                                    {{ $p->sisa_label }}
                                </span>
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Kontrol stok cepat + / - --}}
                <div class="mt-4 flex items-center justify-between gap-3 rounded-2xl bg-[#FAF8F5] px-4 py-2.5">
                    <div>
                        <p class="text-xs text-stone-500">Sisa stok</p>
                        <p class="text-lg font-bold text-stone-900">{{ $p->stok }} <span class="text-sm font-normal text-stone-500">porsi</span></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('mitra.produk.stok', $p->id) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="arah" value="kurang">
                            <button type="submit" class="mitra-btn-minus" aria-label="Kurangi stok {{ $p->nama }}" @disabled($p->stok === 0)>−</button>
                        </form>
                        <form method="POST" action="{{ route('mitra.produk.stok', $p->id) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="arah" value="tambah">
                            <button type="submit" class="mitra-btn-plus" aria-label="Tambah stok {{ $p->nama }}">+</button>
                        </form>
                    </div>
                </div>

                {{-- Garis Pembatas dengan Jarak Pasti --}}
                <hr class="border-stone-100" style="margin: 14px 0;">

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" data-edit
                            data-produk="{{ json_encode([
                                'id' => $p->id, 'nama' => $p->nama, 'kategori' => $p->kategori_slug, 'harga_normal' => $p->harga_normal,
                                'persen_diskon' => $p->persen_diskon, 'stok' => $p->stok, 'batas_ambil' => $p->batas_ambil->format('Y-m-d\TH:i'), 'tayang' => $p->tayang,
                            ]) }}"
                            class="mitra-pill-btn">
                        Ubah
                    </button>
                    <form method="POST" action="{{ route('mitra.produk.tayang', $p->id) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="mitra-pill-btn">{{ $p->tayang ? 'Sembunyikan' : 'Tayangkan' }}</button>
                    </form>
                    <form method="POST" action="{{ route('mitra.produk.destroy', $p->id) }}" onsubmit="return confirm('Hapus paket {{ addslashes($p->nama) }}? Tindakan ini tidak dapat dibatalkan.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="mitra-pill-btn mitra-pill-btn-danger">Hapus</button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>

    {{-- ====== MODAL TAMBAH / UBAH PAKET ====== --}}
    <dialog id="dlg-produk">
        <form method="POST" action="{{ route('mitra.produk.store') }}" enctype="multipart/form-data" id="form-produk" data-store-url="{{ route('mitra.produk.store') }}" data-base-url="{{ url('/mitra/produk') }}" class="max-h-[90vh] overflow-y-auto p-6">
            @csrf
            <input type="hidden" name="_form" value="produk">
            <input type="hidden" name="_method" id="f-method" value="PUT" @disabled(! $modeEdit)>
            <input type="hidden" name="editing_id" id="f-id" value="{{ old('editing_id') }}">

            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="dlg-judul" class="text-xl font-bold text-stone-900">{{ $modeEdit ? 'Ubah Paket Surplus' : 'Tambah Paket Surplus' }}</h2>
                    <p class="text-sm text-stone-500">Tentukan persentase diskon sesuai kebijakan toko Anda ({{ $minDiskon }}% – {{ $maxDiskon }}%).</p>
                </div>
                <button type="button" id="dlg-tutup" aria-label="Tutup" class="grid h-9 w-9 place-items-center rounded-2xl border border-stone-200 text-stone-500 hover:text-stone-900">✕</button>
            </div>

            <div class="mt-5 space-y-4">
                <div>
                    <label for="f-nama" class="{{ $label }}">Nama paket</label>
                    <input id="f-nama" name="nama" type="text" required maxlength="80" value="{{ old('nama') }}" placeholder="Contoh: Paket Roti Artisan Campur" class="{{ $input }}">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="f-kategori" class="{{ $label }}">Kategori</label>
                        <select id="f-kategori" name="kategori" required class="{{ $input }}">
                            @foreach ($kategori as $slug => $namaKategori)
                                <option value="{{ $slug }}" @selected(old('kategori') === $slug)>{{ $namaKategori }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="f-stok" class="{{ $label }}">Stok (porsi)</label>
                        <input id="f-stok" name="stok" type="number" min="0" max="500" required value="{{ old('stok', 1) }}" class="{{ $input }}">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="f-harga" class="{{ $label }}">Harga normal (Rp)</label>
                        <input id="f-harga" name="harga_normal" type="number" min="5000" max="1000000" step="500" required value="{{ old('harga_normal') }}" placeholder="60000" class="{{ $input }}">
                    </div>
                    <div>
                        <label for="f-batas" class="{{ $label }}">Batas waktu ambil</label>
                        <input id="f-batas" name="batas_ambil" type="datetime-local" required value="{{ old('batas_ambil', $defaultBatas) }}" class="{{ $input }}">
                    </div>
                </div>

                {{-- Kalkulator diskon fleksibel --}}
                <div class="rounded-2xl border border-orange-200/80 bg-orange-50/70 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <label for="f-persen" class="text-sm font-medium text-stone-800">Diskon surplus ({{ $minDiskon }}% – {{ $maxDiskon }}%)</label>
                        <div class="flex items-center gap-1 rounded-xl border border-orange-200 bg-white px-2.5 py-1">
                            <input id="f-persen-angka" type="number" min="{{ $minDiskon }}" max="{{ $maxDiskon }}" step="1" value="{{ old('persen_diskon', 50) }}"
                                   class="w-12 text-right text-base font-bold text-orange-600 focus:outline-none">
                            <span class="text-sm font-bold text-stone-500">%</span>
                        </div>
                    </div>
                    <input id="f-persen" name="persen_diskon" type="range" min="{{ $minDiskon }}" max="{{ $maxDiskon }}" step="1" value="{{ old('persen_diskon', 50) }}" class="mt-2.5 w-full accent-orange-600">

                    <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-2xl bg-white p-3">
                            <p class="text-xs text-stone-500">Harga jual surplus</p>
                            <p id="hasil-harga" class="text-lg font-bold text-orange-600">—</p>
                        </div>
                        <div class="rounded-2xl bg-white p-3">
                            <p class="text-xs text-stone-500">Pembeli hemat</p>
                            <p id="hasil-hemat" class="text-lg font-bold text-emerald-600">—</p>
                        </div>
                    </div>
                    <p id="hasil-rentang" class="mt-3 text-xs text-stone-600">Isi harga normal untuk melihat simulasi harga jual.</p>

                    <div class="mt-3 border-t border-orange-200/70 pt-3">
                        <label for="f-inginharga" class="mb-1 block text-xs font-medium text-stone-700">Atau ketik harga jual yang diinginkan (opsional)</label>
                        <input id="f-inginharga" type="number" min="0" step="100" placeholder="Contoh: 24000" class="{{ $input }} py-2 text-sm">
                        <p id="peringatan" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
                    </div>
                </div>

                <div>
                    <label for="f-foto" class="{{ $label }}">Foto paket <span class="font-normal text-stone-400">(opsional, JPG/PNG/WEBP maks. 2 MB)</span></label>
                    <input id="f-foto" name="foto" type="file" accept="image/png,image/jpeg,image/webp"
                           class="block w-full text-sm text-stone-600 file:mr-4 file:rounded-2xl file:border-0 file:bg-orange-100 file:px-4 file:py-2 file:font-medium file:text-orange-700 hover:file:bg-orange-200">
                </div>

                <div>
                    <input type="hidden" name="tayang" value="0">
                    <label class="flex items-center gap-2.5 text-sm text-stone-700">
                        <input id="f-tayang" type="checkbox" name="tayang" value="1" @checked(old('tayang', true)) class="h-5 w-5 rounded-md border-stone-300 text-orange-600 focus:ring-orange-500">
                        Tayangkan di katalog pembeli
                    </label>
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-2 border-t border-stone-100 pt-5 sm:flex-row sm:justify-end">
                <button type="button" id="dlg-batal" class="min-h-11 rounded-2xl border border-stone-200 bg-white px-6 py-2.5 font-medium text-stone-700 shadow-sm hover:border-orange-300 hover:text-orange-600">Batal</button>
                <button type="submit" class="min-h-11 rounded-2xl bg-orange-600 px-6 py-2.5 font-medium text-white shadow-sm transition hover:bg-orange-700">Simpan Paket</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
<script>
    (function () {
        const $ = (id) => document.getElementById(id);
        const dlg = $('dlg-produk');
        const MIN_D = {{ (int) $minDiskon }};
        const MAX_D = {{ (int) $maxDiskon }};
        const rupiah = (n) => n === 0 ? 'Gratis (Rp 0)' : 'Rp ' + Math.round(n).toLocaleString('id-ID');
        const hargaDiskon = (normal, persen) => Math.max(0, Math.round(normal * (100 - persen) / 100 / 100) * 100);
        const clampD = (v) => Math.min(MAX_D, Math.max(MIN_D, v));

        function hitung() {
            const normal = parseInt($('f-harga').value, 10) || 0;
            let persen = parseInt($('f-persen').value, 10);
            if (isNaN(persen)) persen = MIN_D;
            persen = clampD(persen);

            $('f-persen').value = persen;
            $('f-persen-angka').value = persen;

            if (normal <= 0) {
                $('hasil-harga').textContent = '—';
                $('hasil-hemat').textContent = '—';
                $('hasil-rentang').textContent = 'Isi harga normal untuk melihat simulasi harga jual.';
                return;
            }
            const harga = hargaDiskon(normal, persen);
            $('hasil-harga').textContent = rupiah(harga);
            $('hasil-hemat').textContent = 'Rp ' + Math.round(normal - harga).toLocaleString('id-ID');
            $('hasil-rentang').textContent = 'Potongan ' + persen + '% dari harga normal ' + rupiah(normal) + '.';
        }

        $('f-persen-angka').addEventListener('input', function () {
            const val = parseInt(this.value, 10);
            if (!isNaN(val)) {
                $('f-persen').value = clampD(val);
                hitung();
            }
        });

        $('f-persen-angka').addEventListener('blur', hitung);

        $('f-inginharga').addEventListener('input', function () {
            const normal = parseInt($('f-harga').value, 10) || 0;
            const ingin = parseInt(this.value, 10);
            const info = $('peringatan');
            info.classList.add('hidden');
            if (!normal || isNaN(ingin)) return;

            const mentah = Math.round((1 - ingin / normal) * 100);
            const akhir = clampD(mentah);
            $('f-persen').value = akhir;
            if (mentah < MIN_D || mentah > MAX_D) {
                info.textContent = 'Diskon otomatis disesuaikan ke rentang ' + MIN_D + '%–' + MAX_D + '% (' + akhir + '%).';
                info.classList.remove('hidden');
            }
            hitung();
        });

        ['input', 'change'].forEach((ev) => {
            $('f-harga').addEventListener(ev, hitung);
            $('f-persen').addEventListener(ev, hitung);
        });

        function buka(mode, p) {
            const form = $('form-produk');
            form.action = mode === 'edit' ? form.dataset.baseUrl + '/' + p.id : form.dataset.storeUrl;
            $('f-method').disabled = mode !== 'edit';
            $('f-foto').value = '';
            $('dlg-judul').textContent = mode === 'edit' ? 'Ubah Paket Surplus' : 'Tambah Paket Surplus';
            $('f-id').value = p ? p.id : '';
            $('f-nama').value = p ? p.nama : '';
            $('f-kategori').value = p ? p.kategori : $('f-kategori').options[0].value;
            $('f-stok').value = p ? p.stok : 1;
            $('f-harga').value = p ? p.harga_normal : '';
            $('f-batas').value = p ? p.batas_ambil : @json($defaultBatas);
            $('f-persen').value = p ? clampD(p.persen_diskon) : clampD(50);
            $('f-tayang').checked = p ? !!p.tayang : true;
            $('f-inginharga').value = '';
            $('peringatan').classList.add('hidden');
            hitung();
            dlg.showModal();
        }

        $('btn-tambah').addEventListener('click', () => buka('tambah', null));
        document.querySelectorAll('[data-edit]').forEach((btn) =>
            btn.addEventListener('click', () => buka('edit', JSON.parse(btn.dataset.produk)))
        );
        $('dlg-tutup').addEventListener('click', () => dlg.close());
        $('dlg-batal').addEventListener('click', () => dlg.close());
        dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });

        hitung();
        @if ($bukaLagi)
            if ($('f-id').value) { const f = $('form-produk'); f.action = f.dataset.baseUrl + '/' + $('f-id').value; }
            dlg.showModal();
        @endif

        function perbaruiHitungMundur() {
            const sekarangMs = Date.now();
            document.querySelectorAll('[data-countdown]').forEach((el) => {
                const targetMs = parseInt(el.dataset.countdown, 10);
                if (isNaN(targetMs)) return;

                const sisaDetik = Math.max(0, Math.floor((targetMs - sekarangMs) / 1000));
                const menit = Math.floor(sisaDetik / 60);

                if (sisaDetik <= 0 || menit <= 0) {
                    el.textContent = 'Waktu habis';
                    el.classList.remove('text-orange-600');
                    el.classList.add('text-red-600');
                    return;
                }

                el.classList.remove('text-red-600');
                el.classList.add('text-orange-600');

                const jam = Math.floor(menit / 60);
                el.textContent = jam > 0 ? jam + ' j ' + (menit % 60) + ' m lagi' : menit + ' m lagi';
            });
        }
        perbaruiHitungMundur();
        setInterval(perbaruiHitungMundur, 30000);
    })();
</script>
@endpush
