@extends('layouts.mitra')
@section('title', 'Keuangan & Tarik Dana')
@section('page_title', 'Keuangan & Tarik Dana')

@section('content')
    @php
        $toneCair = ['tersedia' => 'emerald', 'tertahan' => 'amber', 'dicairkan' => 'stone'];
        $labelCair = ['tersedia' => 'Siap Ditarik', 'tertahan' => 'Ditahan (belum diambil)', 'dicairkan' => 'Sudah Dicairkan'];
        $toneWd = ['menunggu' => 'amber', 'berhasil' => 'emerald', 'ditolak' => 'red'];
        $labelWd = ['menunggu' => 'Diproses', 'berhasil' => 'Berhasil', 'ditolak' => 'Ditolak'];
        $input = 'w-full rounded-2xl border border-stone-200 bg-[#FDF5E9] px-4 py-3 text-lg font-bold text-stone-900 placeholder:font-normal placeholder:text-stone-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-orange-500/15';
        $bisaTarik = $saldo >= $minWithdraw;
    @endphp

    {{-- ====== KARTU RINGKASAN SALDO & PENDAPATAN (PIPIH NAMUN LEGA) ====== --}}
    <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        {{-- Kartu Utama Saldo Siap Tarik --}}
        <div class="flex flex-col justify-between rounded-3xl bg-orange-600 p-5 text-white shadow-sm xl:col-span-2">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-orange-100 sm:text-sm">Saldo Siap Tarik</p>
                    <span class="rounded-full bg-white/15 px-3 py-0.5 text-[11px] font-semibold text-white">Dompet Mitra</span>
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{{ $rp($saldo) }}</p>
            </div>

            <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-orange-700/60 px-3.5 py-2 text-xs text-orange-50">
                <span>Saldo tertahan (menunggu pick-up):</span>
                <span class="font-bold text-white">{{ $rp($ringkas->tertahan) }}</span>
            </div>
        </div>

        {{-- Kartu Pendapatan Kotor --}}
        <div class="flex flex-col justify-between rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
            <div>
                <p class="text-xs font-medium text-stone-500 sm:text-sm">Pendapatan Kotor</p>
                <p class="mt-2 text-2xl font-bold tracking-tight text-stone-900">{{ $rp($ringkas->kotor) }}</p>
            </div>
            <p class="mt-3.5 border-t border-stone-100 pt-2.5 text-xs text-stone-500">Total dari seluruh pesanan dibayar</p>
        </div>

        {{-- Kartu Potongan Komisi & Bersih --}}
        <div class="flex flex-col justify-between rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
            <div>
                <p class="text-xs font-medium text-stone-500 sm:text-sm">Potongan Komisi {{ $komisi }}%</p>
                <p class="mt-2 text-2xl font-bold tracking-tight text-red-600">− {{ $rp($ringkas->komisi) }}</p>
            </div>
            <p class="mt-3.5 border-t border-stone-100 pt-2.5 text-xs text-stone-500">
                Bersih diterima: <span class="font-bold text-emerald-600">{{ $rp($ringkas->bersih) }}</span>
            </p>
        </div>
    </section>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">

        {{-- ====== FORM TARIK DANA ====== --}}
        <section class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm sm:p-6">
            <div>
                <h2 class="text-lg font-bold text-stone-900">Ajukan Tarik Dana</h2>
                <p class="mt-1 text-sm text-stone-500">Dana dikirim ke rekening terdaftar. Minimal penarikan <span class="font-semibold text-stone-700">{{ $rp($minWithdraw) }}</span>.</p>
            </div>

            {{-- Kartu Rekening Tujuan --}}
            <div class="mt-4 rounded-2xl border border-stone-200/80 bg-[#FAF8F5] p-4 text-sm">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Rekening Tujuan</p>
                        <p class="mt-1 font-mono text-base font-bold text-stone-900">
                            {{ $profil->bank }} · •••• {{ substr($profil->no_rek, -4) }}
                        </p>
                        <p class="mt-0.5 truncate text-xs font-medium text-stone-600">a.n. {{ $profil->atas_nama }}</p>
                    </div>
                    <a href="{{ route('mitra.profil.index') }}" class="shrink-0 rounded-xl border border-stone-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-orange-600 shadow-sm transition hover:border-orange-300 hover:bg-orange-50">
                        Ubah
                    </a>
                </div>
            </div>

            <form method="POST" action="{{ route('mitra.aksi') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="aksi" value="tarik-dana">

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label for="jumlah" class="block text-sm font-medium text-stone-800">Jumlah penarikan (Rp)</label>
                        @if ($bisaTarik)
                            <button type="button" id="tarik-semua" class="text-xs font-bold text-orange-600 hover:text-orange-700">
                                Tarik semua ({{ $rp($saldo) }})
                            </button>
                        @endif
                    </div>
                    <input id="jumlah" name="jumlah" type="number" inputmode="numeric" min="{{ $minWithdraw }}" max="{{ $saldo }}" step="1000" required
                           value="{{ old('aksi') === 'tarik-dana' ? old('jumlah') : '' }}" placeholder="{{ $minWithdraw }}" class="{{ $input }}"
                           @disabled(! $bisaTarik)>
                </div>

                {{-- Pilihan Nominal Cepat --}}
                @if ($bisaTarik)
                    <div class="grid grid-cols-3 gap-2">
                        @foreach ([50000 => 'Rp 50rb', 100000 => 'Rp 100rb', 250000 => 'Rp 250rb'] as $nom => $labelNom)
                            @if ($saldo >= $nom)
                                <button type="button" data-nominal="{{ $nom }}"
                                        class="btn-nominal rounded-xl border border-stone-200 bg-stone-50 py-1.5 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700">
                                    {{ $labelNom }}
                                </button>
                            @endif
                        @endforeach
                    </div>
                @else
                    <p class="rounded-2xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-medium text-amber-800">
                        Saldo siap tarik belum mencapai batas minimal penarikan sebesar {{ $rp($minWithdraw) }}.
                    </p>
                @endif

                <button type="submit"
                        @disabled(! $bisaTarik)
                        class="min-h-12 w-full rounded-2xl py-3 text-sm font-bold shadow-sm transition {{ $bisaTarik ? 'bg-orange-600 text-white hover:bg-orange-700' : 'cursor-not-allowed bg-stone-200 text-stone-500' }}">
                    Ajukan Penarikan
                </button>
            </form>
        </section>

        {{-- ====== RIWAYAT TARIK DANA ====== --}}
        <section class="flex flex-col rounded-3xl border border-stone-200 bg-white shadow-sm xl:col-span-2">
            <div class="flex items-center justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">Riwayat Penarikan Dana</h2>
                    <p class="text-sm text-stone-500">Status pencairan ke rekening bank Anda.</p>
                </div>
                <span class="rounded-full bg-stone-100 px-3 py-1 text-xs font-bold text-stone-600">{{ count($withdraw) }} transaksi</span>
            </div>

            <div class="flex-1 overflow-x-auto">
                <table class="w-full min-w-[520px] text-left text-sm">
                    <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Tanggal</th>
                            <th class="px-5 py-3 font-medium">Rekening</th>
                            <th class="px-5 py-3 font-medium">Jumlah</th>
                            <th class="px-5 py-3 text-right font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($withdraw as $w)
                            <tr class="border-t border-stone-100 align-middle transition hover:bg-stone-50/60">
                                <td class="px-5 py-3.5 text-stone-600">{{ $w->tanggal->translatedFormat('d M Y') }}</td>
                                <td class="px-5 py-3.5 font-medium text-stone-700">{{ $w->tujuan }}</td>
                                <td class="px-5 py-3.5 font-bold text-stone-900">{{ $rp($w->jumlah) }}</td>
                                <td class="px-5 py-3.5 text-right"><x-badge :tone="$toneWd[$w->status]">{{ $labelWd[$w->status] }}</x-badge></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-16 text-center">
                                    <p class="font-bold text-stone-800">Belum ada riwayat penarikan dana</p>
                                    <p class="mt-1 text-xs text-stone-500">Pengajuan pencairan dana ke rekening Anda akan tercatat di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- ====== RIWAYAT PENDAPATAN BERSIH ====== --}}
    <section class="mt-6 rounded-3xl border border-stone-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
            <div>
                <h2 class="text-lg font-bold text-stone-900">Riwayat Pendapatan Bersih</h2>
                <p class="text-sm text-stone-500">Rincian setiap pesanan setelah dipotong komisi platform {{ $komisi }}%.</p>
            </div>
            <span class="rounded-full bg-stone-100 px-3 py-1 text-xs font-bold text-stone-600">{{ count($riwayat) }} pesanan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Tanggal</th>
                        <th class="px-5 py-3 font-medium">Pesanan</th>
                        <th class="px-5 py-3 text-right font-medium">Kotor</th>
                        <th class="px-5 py-3 text-right font-medium">Komisi {{ $komisi }}%</th>
                        <th class="px-5 py-3 text-right font-medium">Bersih</th>
                        <th class="px-5 py-3 text-right font-medium">Status Pencairan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayat as $r)
                        <tr class="border-t border-stone-100 align-middle transition hover:bg-stone-50/60">
                            <td class="px-5 py-3.5 text-stone-600">{{ $r->tanggal->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-5 py-3.5">
                                <span class="rounded-xl border border-dashed border-stone-300 bg-[#FAF8F5] px-2.5 py-1 font-mono text-xs font-bold tracking-wider text-stone-800">{{ $r->kode }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right text-stone-700">{{ $rp($r->kotor) }}</td>
                            <td class="px-5 py-3.5 text-right text-red-600">− {{ $rp($r->komisi) }}</td>
                            <td class="px-5 py-3.5 text-right font-bold text-emerald-600">{{ $rp($r->bersih) }}</td>
                            <td class="px-5 py-3.5 text-right"><x-badge :tone="$toneCair[$r->status]">{{ $labelCair[$r->status] }}</x-badge></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center">
                                <p class="font-bold text-stone-800">Belum ada riwayat pendapatan</p>
                                <p class="mt-1 text-xs text-stone-500">Pendapatan dari pesanan yang telah dibayar dan divalidasi akan muncul di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="border-t border-stone-100 px-5 py-3 text-xs text-stone-500 sm:px-6">Catatan: Dana pesanan baru dapat ditarik setelah tiket pick-up divalidasi saat pengambilan.</p>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        const inputJumlah = document.getElementById('jumlah');
        const btnSemua = document.getElementById('tarik-semua');

        if (btnSemua && inputJumlah) {
            btnSemua.addEventListener('click', function () {
                inputJumlah.value = {{ (int) $saldo }};
            });
        }

        document.querySelectorAll('.btn-nominal').forEach((btn) => {
            btn.addEventListener('click', function () {
                if (inputJumlah && !inputJumlah.disabled) {
                    inputJumlah.value = this.dataset.nominal;
                }
            });
        });
    })();
</script>
@endpush