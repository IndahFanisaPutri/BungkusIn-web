@extends('layouts.mitra')
@section('title', 'Profil & Jam Toko')
@section('page_title', 'Profil & Jam Toko')

@section('content')
    @php
        $input = 'w-full rounded-2xl border border-stone-200 bg-[#FDF5E9] px-4 py-2.5 text-sm font-medium text-stone-900 placeholder:font-normal placeholder:text-stone-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/15';
        $label = 'mb-1.5 block text-xs font-semibold text-stone-700';
        $v = fn (string $k) => old($k, $profil->{$k} ?? '');
        $lat = $v('latitude');
        $lng = $v('longitude');
        $namaProfil = $profil->nama_toko ?? 'Toko Anda';
        $kataProfil = preg_split('/\s+/', trim($namaProfil), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $inisial = Str::upper(
            Str::substr($kataProfil[0] ?? 'T', 0, 1) . Str::substr($kataProfil[1] ?? ($kataProfil[0] ?? 'K'), 0, 1)
        );
    @endphp

    <form method="POST" action="{{ route('mitra.aksi') }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="aksi" value="simpan-profil">

        <div class="grid items-start gap-5 lg:grid-cols-2">

            {{-- ====== KOLOM KIRI: IDENTITAS & LOKASI TOKO ====== --}}
            <div class="space-y-5">
                {{-- Informasi Toko --}}
                <section class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 pb-4">
                        <div>
                            <h2 class="text-base font-bold text-stone-900">Informasi Toko</h2>
                            <p class="text-xs text-stone-500">Identitas utama toko yang ditampilkan ke pembeli.</p>
                        </div>
                        <x-badge :tone="$profil->verifikasi === 'approved' ? 'emerald' : 'amber'">
                            {{ $profil->verifikasi === 'approved' ? 'Terverifikasi' : 'Menunggu Verifikasi' }}
                        </x-badge>
                    </div>

                    {{-- Foto Profil Toko --}}
                    <div class="mt-4 flex flex-col gap-4 rounded-2xl border border-stone-200/80 bg-[#FAF8F5] p-4 sm:flex-row sm:items-center">
                        <div class="relative h-20 w-20 shrink-0 overflow-hidden rounded-2xl bg-orange-100 shadow-sm">
                            <img id="preview-foto-toko"
                                 src="{{ $profil->foto ?? '' }}"
                                 alt="{{ $profil->nama_toko }}"
                                 class="{{ $profil->foto ? '' : 'hidden' }} h-full w-full object-cover">
                            <div id="fallback-foto-toko"
                                 class="{{ $profil->foto ? 'hidden' : 'grid' }} h-full w-full place-items-center text-lg font-bold text-orange-700">
                                {{ $inisial }}
                            </div>
                        </div>

                        <div class="min-w-0 flex-1">
                            <label for="foto" class="block text-xs font-bold text-stone-800">Foto Profil Toko</label>
                            <p class="mt-0.5 text-xs leading-relaxed text-stone-500">
                                Logo atau foto etalase toko (JPG, PNG, WEBP maks. 2 MB). Tampil di beranda pelanggan.
                            </p>
                            <div class="mt-2.5 flex flex-wrap items-center gap-3">
                                <input id="foto"
                                       name="foto"
                                       type="file"
                                       accept="image/jpeg,image/png,image/webp"
                                       onchange="previewFotoToko(this)"
                                       class="block w-full max-w-xs text-xs text-stone-600 file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-orange-600 file:px-4 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-orange-500">

                                @if ($profil->foto)
                                    <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-red-600 hover:text-red-700">
                                        <input type="checkbox" name="hapus_foto" value="1" class="rounded border-stone-300 text-red-600 focus:ring-red-500">
                                        Hapus foto saat ini
                                    </label>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="nama_toko" class="{{ $label }}">Nama Toko</label>
                            <input id="nama_toko" name="nama_toko" type="text" required maxlength="80" value="{{ $v('nama_toko') }}" class="{{ $input }}">
                        </div>
                        <div>
                            <label for="telepon" class="{{ $label }}">No. Telepon / WhatsApp</label>
                            <input id="telepon" name="telepon" type="tel" required value="{{ $v('telepon') }}" class="{{ $input }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="deskripsi" class="{{ $label }}">Deskripsi Singkat <span class="font-normal text-stone-400">(opsional)</span></label>
                            <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="300" placeholder="Ceritakan singkat jenis produk makanan di toko Anda..." class="{{ $input }}">{{ $v('deskripsi') }}</textarea>
                        </div>
                    </div>
                </section>

                {{-- Alamat & Titik Pengambilan --}}
                <section class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 pb-4">
                        <div>
                            <h2 class="text-base font-bold text-stone-900">Alamat &amp; Titik Pengambilan</h2>
                            <p class="text-xs text-stone-500">Acuan lokasi pembeli saat mengambil pesanan.</p>
                        </div>
                        @if ($lat !== '' && $lng !== '')
                            <a href="https://www.google.com/maps?q={{ $lat }},{{ $lng }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-stone-50 px-3 py-1.5 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700">
                                Google Maps →
                            </a>
                        @endif
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="alamat" class="{{ $label }}">Alamat Lengkap</label>
                            <textarea id="alamat" name="alamat" rows="2" required maxlength="255" class="{{ $input }}">{{ $v('alamat') }}</textarea>
                        </div>
                        <div>
                            <label for="latitude" class="{{ $label }}">Latitude</label>
                            <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ $lat }}" placeholder="-0.947083" class="{{ $input }}">
                        </div>
                        <div>
                            <label for="longitude" class="{{ $label }}">Longitude</label>
                            <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ $lng }}" placeholder="100.417178" class="{{ $input }}">
                        </div>
                    </div>
                </section>
            </div>

            {{-- ====== KOLOM KANAN: OPERASIONAL, REKENING & TOMBOL SIMPAN ====== --}}
            <div class="space-y-5">
                {{-- Jam Operasional & Pick-Up --}}
                <section class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="border-b border-stone-100 pb-4">
                        <h2 class="text-base font-bold text-stone-900">Jam Operasional &amp; Batas Pick-Up</h2>
                        <p class="text-xs text-stone-500">Atur jam buka reguler dan rentang waktu pengambilan surplus.</p>
                    </div>

                    <div class="mt-4 space-y-4">
                        <div class="rounded-2xl border border-stone-200/80 bg-[#FAF8F5] p-4">
                            <p class="mb-3 text-xs font-bold uppercase tracking-wider text-stone-500">Jam Operasional Toko</p>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="jam_buka" class="{{ $label }}">Jam Buka</label>
                                    <input id="jam_buka" name="jam_buka" type="time" required value="{{ $v('jam_buka') }}" class="{{ $input }}">
                                </div>
                                <div>
                                    <label for="jam_tutup" class="{{ $label }}">Jam Tutup</label>
                                    <input id="jam_tutup" name="jam_tutup" type="time" required value="{{ $v('jam_tutup') }}" class="{{ $input }}">
                                </div>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4">
                            <p class="mb-3 text-xs font-bold uppercase tracking-wider text-emerald-800">Jendela Pengambilan Surplus</p>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="pickup_mulai" class="{{ $label }}">Mulai Ambil</label>
                                    <input id="pickup_mulai" name="pickup_mulai" type="time" required value="{{ $v('pickup_mulai') }}" class="{{ $input }}">
                                </div>
                                <div>
                                    <label for="pickup_akhir" class="{{ $label }}">Batas Akhir</label>
                                    <input id="pickup_akhir" name="pickup_akhir" type="time" required value="{{ $v('pickup_akhir') }}" class="{{ $input }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Rekening Bank --}}
                <section class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="border-b border-stone-100 pb-4">
                        <h2 class="text-base font-bold text-stone-900">Rekening Pencairan Dana</h2>
                        <p class="text-xs text-stone-500">Dana penjualan dikirim ke rekening ini. Pastikan atas nama sesuai buku tabungan.</p>
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="bank" class="{{ $label }}">Bank Tujuan</label>
                            <select id="bank" name="bank" required class="{{ $input }}">
                                @foreach ($bank as $b)
                                    <option value="{{ $b }}" @selected($v('bank') === $b)>{{ $b }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="no_rek" class="{{ $label }}">Nomor Rekening</label>
                            <input id="no_rek" name="no_rek" type="text" inputmode="numeric" required pattern="[0-9]{6,20}" value="{{ $v('no_rek') }}" class="{{ $input }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="atas_nama" class="{{ $label }}">Atas Nama</label>
                            <input id="atas_nama" name="atas_nama" type="text" required maxlength="80" value="{{ $v('atas_nama') }}" class="{{ $input }}">
                        </div>
                    </div>
                </section>

                {{-- Tombol Simpan --}}
                <div class="flex items-center justify-end">
                    <button type="submit" class="min-h-12 w-full rounded-2xl bg-orange-600 px-8 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-orange-700 sm:w-auto">
                        Simpan Profil Toko
                    </button>
                </div>
            </div>

        </div>
    </form>

    <script>
        function previewFotoToko(input) {
            if (!input.files || !input.files[0]) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                const img = document.getElementById('preview-foto-toko');
                const fallback = document.getElementById('fallback-foto-toko');
                img.src = e.target.result;
                img.classList.remove('hidden');
                if (fallback) fallback.classList.add('hidden');
            };
            reader.readAsDataURL(input.files[0]);
        }
    </script>
@endsection