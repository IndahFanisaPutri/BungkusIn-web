{{--
    Tombol aksi berbentuk form (Panel Mitra).
    A) Aksi nyata  : <x-mitra-btn :url="route('mitra.produk.stok', $id)" method="PATCH" :fields="['arah' => 'tambah']" tone="emerald">+</x-mitra-btn>
    B) Aksi simulasi: <x-mitra-btn aksi="validasi-tiket" :fields="['kode' => $kode]">Validasi</x-mitra-btn>
--}}
@props(['aksi' => null, 'tone' => 'stone', 'confirm' => null, 'fields' => [], 'block' => false, 'url' => null, 'method' => 'POST'])
@php
    $tones = [
        'emerald' => 'bg-emerald-600 text-white hover:bg-emerald-700',
        'orange'  => 'bg-orange-600 text-white hover:bg-orange-700',
        'red'     => 'border border-red-200 bg-white text-red-600 hover:bg-red-50',
        'stone'   => 'border border-stone-200 bg-white text-stone-700 hover:border-orange-300 hover:text-orange-600',
    ];
@endphp
<form method="POST" action="{{ $url ?? route('mitra.aksi') }}" class="{{ $block ? 'w-full' : 'inline-block' }}"
      @if ($confirm) onsubmit="return confirm(@js($confirm))" @endif>
    @csrf
    @if (strtoupper($method) !== 'POST') @method($method) @endif
    @if ($aksi) <input type="hidden" name="aksi" value="{{ $aksi }}"> @endif
    @foreach ($fields as $nama => $nilai)
        <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
    @endforeach
    <button type="submit"
            {{ $attributes->class([
                'inline-flex min-h-9 items-center justify-center rounded-2xl px-3.5 py-1.5 text-sm font-medium shadow-sm transition disabled:cursor-not-allowed disabled:opacity-50',
                'w-full' => $block,
                $tones[$tone] ?? $tones['stone'],
            ]) }}>{{ $slot }}</button>
</form>
