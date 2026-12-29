{{-- Kartu toko (data asli dari tabel stores). Variabel: $t {id, nama, alamat, buka, ikon, paket, foto?, jarak_teks?}, $fav (bool) --}}
@php
    $jamBuka = $t->jam_buka ?? ($t->buka_jam ?? '08:00');
    $jamTutup = $t->jam_tutup ?? ($t->tutup_jam ?? '21:00');
    $teksJamBuka = !empty($t->jam_operasional) ? $t->jam_operasional : "{$jamBuka} – {$jamTutup} WIB";

    $ratingToko = data_get($t, 'rating', data_get($t, 'avg_rating', data_get($t, 'rating_rata_rata')));
    $jumlahUlasanToko = data_get(
        $t,
        'jml_ulasan',
        data_get($t, 'ulasan_count', data_get($t, 'reviews_count', data_get($t, 'total_ulasan', 0)))
    );

    $isFavToko = (bool) ($fav ?? data_get($t, 'is_favorit', data_get($t, 'favorit', false)));

    $fotoTokoRaw = $t->foto ?? null;
    $fotoTokoSrc = is_string($fotoTokoRaw) ? preg_replace('/\s+/', '', trim($fotoTokoRaw)) : null;
    if (is_string($fotoTokoRaw) && !preg_match('#^data:image/[^;]+;base64,#i', $fotoTokoSrc ?? '')) {
        $fotoTokoSrc = trim($fotoTokoRaw);
    }
    $adaFotoToko = is_string($fotoTokoSrc)
        && $fotoTokoSrc !== ''
        && (
            preg_match('#^data:image/(png|jpe?g|webp|gif);base64,#i', $fotoTokoSrc)
            || preg_match('#^(https?://|/)#i', $fotoTokoSrc)
        );
    $ikonToko = !empty($t->ikon) ? $t->ikon : '🏪';
@endphp

<article class="flex flex-col justify-between rounded-3xl border border-stone-200 bg-white p-5 shadow-sm transition hover:border-orange-200 hover:shadow-md">
    <div class="flex items-start justify-between gap-3">
        <div class="flex min-w-0 items-start gap-4">
            <div style="width: 92px; height: 92px;" class="relative shrink-0 overflow-hidden rounded-full border border-stone-200 bg-[#FAF3E8] shadow-sm">
                @if ($adaFotoToko)
                    <img src="{{ $fotoTokoSrc }}"
                         alt="{{ $t->nama }}"
                         loading="lazy"
                         decoding="async"
                         class="h-full w-full rounded-full object-cover"
                         onerror="this.classList.add('hidden'); const fb = this.nextElementSibling; if (fb) fb.classList.remove('hidden');">
                    <span class="hidden grid h-full w-full place-items-center text-3xl" aria-hidden="true">{{ $ikonToko }}</span>
                @else
                    <span class="grid h-full w-full place-items-center text-3xl" aria-hidden="true">{{ $ikonToko }}</span>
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

                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-extrabold text-amber-950">
                        <span class="text-amber-600" aria-hidden="true">★</span>
                        @if (!is_null($ratingToko) && is_numeric($ratingToko) && (float) $ratingToko > 0)
                            <span>{{ number_format((float) $ratingToko, 1) }}</span>
                            <span class="font-semibold text-amber-900">({{ (int) $jumlahUlasanToko }})</span>
                        @else
                            <span class="font-semibold text-amber-900">Baru</span>
                        @endif
                    </span>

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

        <form method="POST" action="{{ route('favorit.toggle') }}" class="shrink-0" onsubmit="return toggleFavoritTokoCard(this, event);">
            @csrf
            <input type="hidden" name="toko" value="{{ $t->id }}">
            <button type="submit"
                    data-fav-aktif="{{ $isFavToko ? '1' : '0' }}"
                    aria-label="{{ $isFavToko ? 'Hapus '.$t->nama.' dari favorit' : 'Tambah '.$t->nama.' ke favorit' }}"
                    aria-pressed="{{ $isFavToko ? 'true' : 'false' }}"
                    title="{{ $isFavToko ? 'Tersimpan di Toko Favorit' : 'Tambahkan ke Toko Favorit' }}"
                    style="background-color: #fef2f2; border: 1px solid #fecaca; color: #ef4444;"
                    class="btn-favorit-toko grid h-10 w-10 shrink-0 cursor-pointer place-items-center rounded-full shadow-2xs transition hover:scale-105 hover:brightness-95 active:scale-95">
                <svg viewBox="0 0 24 24"
                     class="h-5 w-5 transition-transform duration-150"
                     fill="{{ $isFavToko ? '#ef4444' : 'none' }}"
                     stroke="#ef4444"
                     stroke-width="2"
                     aria-hidden="true">
                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                </svg>
            </button>
        </form>
    </div>

    <div class="mt-4 flex items-center justify-between border-t border-stone-100 pt-3 text-xs">
        <span class="font-bold text-stone-800">{{ $t->paket }} paket tersedia</span>
    </div>
</article>

@once
    @push('scripts')
        <script>
            function setTampilanHatiToko(btn, aktif) {
                if (!btn) return;
                const isAktif = Boolean(aktif);
                btn.dataset.favAktif = isAktif ? '1' : '0';
                btn.setAttribute('aria-pressed', isAktif ? 'true' : 'false');
                btn.style.backgroundColor = '#fef2f2';
                btn.style.border = '1px solid #fecaca';
                btn.style.color = '#ef4444';

                const svg = btn.querySelector('svg');
                if (svg) {
                    svg.setAttribute('fill', isAktif ? '#ef4444' : 'none');
                    svg.setAttribute('stroke', '#ef4444');
                }
            }

            async function toggleFavoritTokoCard(form, event) {
                if (!form) return true;
                const btn = form.querySelector('.btn-favorit-toko');
                if (!btn || btn.dataset.proses === '1') {
                    if (event) event.preventDefault();
                    return false;
                }

                if (event) {
                    event.preventDefault();
                    event.stopPropagation();
                }

                const statusSemula = btn.dataset.favAktif === '1';
                const targetAktif = !statusSemula;
                btn.dataset.proses = '1';
                setTampilanHatiToko(btn, targetAktif);

                const formData = new FormData(form);
                const csrfToken = form.querySelector('input[name="_token"]')?.value
                    || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                    || '';

                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: formData,
                        credentials: 'same-origin',
                    });

                    if (res.status === 401 || res.redirected) {
                        window.location.href = res.url || '/login';
                        return false;
                    }

                    if (!res.ok) {
                        throw new Error('Respon server tidak valid');
                    }

                    const contentType = res.headers.get('content-type') || '';
                    if (contentType.includes('application/json')) {
                        const data = await res.json();
                        if (typeof data.favorit === 'boolean') {
                            setTampilanHatiToko(btn, data.favorit);
                        } else if (typeof data.is_favorit === 'boolean') {
                            setTampilanHatiToko(btn, data.is_favorit);
                        } else if (typeof data.aktif === 'boolean') {
                            setTampilanHatiToko(btn, data.aktif);
                        }
                    }
                } catch (err) {
                    setTampilanHatiToko(btn, statusSemula);
                } finally {
                    btn.dataset.proses = '0';
                }

                return false;
            }
        </script>
    @endpush
@endonce