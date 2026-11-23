{{-- Kartu toko (data asli dari tabel stores). Variabel: $t {id, nama, alamat, buka, ikon, paket, foto?, jarak_teks?}, $fav (bool) --}}
@php
    $jamBuka = $t->jam_buka ?? ($t->buka_jam ?? '08:00');
    $jamTutup = $t->jam_tutup ?? ($t->tutup_jam ?? '21:00');
    $teksJamBuka = !empty($t->jam_operasional) ? $t->jam_operasional : "{$jamBuka} – {$jamTutup} WIB";
@endphp

<article class="flex flex-col justify-between rounded-3xl border border-stone-200 bg-white p-5 shadow-sm transition hover:border-orange-200 hover:shadow-md">
    <div class="flex items-start justify-between gap-3">
        <div class="flex min-w-0 items-start gap-4">
            <div style="width: 92px; height: 92px;" class="shrink-0 overflow-hidden rounded-full border border-stone-200 bg-[#FAF3E8] shadow-sm">
                @if (!empty($t->foto))
                    <img src="{{ $t->foto }}"
                         alt="{{ $t->nama }}"
                         class="h-full w-full rounded-full object-cover">
                @else
                    <span class="grid h-full w-full place-items-center text-3xl" aria-hidden="true">{{ $t->ikon }}</span>
                @endif
            </div>

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    @if ($t->buka)
                        <span style="display: inline-flex; align-items: center;" class="rounded-full border border-emerald-200 bg-emerald-100 px-3 py-0.5 text-xs font-extrabold tracking-wider text-emerald-800">
                            <span style="display: inline-block; width: 8px; height: 8px; border-radius: 9999px; background-color: #059669; margin-right: 6px; flex-shrink: 0;" aria-hidden="true"></span>
                            <span>BUKA</span>
                        </span>
                    @else
                        <span style="display: inline-flex; align-items: center;" class="rounded-full border border-stone-200 bg-stone-100 px-3 py-0.5 text-xs font-bold tracking-wider text-stone-700">
                            <span style="display: inline-block; width: 8px; height: 8px; border-radius: 9999px; background-color: #78716c; margin-right: 6px; flex-shrink: 0;" aria-hidden="true"></span>
                            <span>TUTUP</span>
                        </span>
                    @endif

                    @if (!empty($t->jarak_teks))
                        <span class="inline-flex items-center gap-1 rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-bold text-orange-800">
                            <span aria-hidden="true">📍</span>
                            <span>{{ $t->jarak_teks }}</span>
                        </span>
                    @endif
                </div>

                <h3 class="mt-1.5 truncate text-lg font-black tracking-tight text-stone-900 sm:text-xl">
                    <a href="{{ route('toko.show', $t->id) }}" class="transition hover:text-orange-600 hover:underline">
                        {{ $t->nama }}
                    </a>
                </h3>

                <p class="mt-1 flex items-start gap-1.5 text-xs leading-relaxed text-stone-600">
                    <span class="shrink-0 leading-relaxed" aria-hidden="true">📍</span>
                    <span>{{ $t->alamat }}</span>
                </p>

                <p class="mt-1 flex items-center gap-1.5 text-xs font-medium text-stone-700">
                    <span class="shrink-0" aria-hidden="true">🕒</span>
                    <span>Jam buka: <strong class="font-bold text-stone-900">{{ $teksJamBuka }}</strong></span>
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('favorit.toggle') }}">
            @csrf
            <input type="hidden" name="toko" value="{{ $t->id }}">
            <button type="submit" aria-label="{{ $fav ? 'Hapus '.$t->nama.' dari favorit' : 'Tambah '.$t->nama.' ke favorit' }}"
                    class="grid h-10 w-10 shrink-0 place-items-center rounded-full border transition {{ $fav ? 'border-red-200 bg-red-50 text-red-500' : 'border-stone-200 bg-white text-stone-400 hover:text-red-500' }}">
                <x-ikon nama="heart" class="h-5 w-5 {{ $fav ? 'fill-current' : '' }}" />
            </button>
        </form>
    </div>

    <div class="mt-4 flex items-center justify-between border-t border-stone-100 pt-3 text-xs">
        <span class="font-bold text-stone-800">{{ $t->paket }} paket tersedia</span>
    </div>
</article>