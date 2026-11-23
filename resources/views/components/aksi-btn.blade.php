{{--
    Tombol aksi kecil berbentuk form (Panel Admin).
    A) Aksi nyata  : <x-aksi-btn :url="route('admin.mitra.status', $id)" method="PATCH" :fields="['status' => 'approved']" tone="emerald">Setujui</x-aksi-btn>
    B) Aksi simulasi: <x-aksi-btn aksi="simpan-komisi" :ref="$x" tone="stone">Simpan</x-aksi-btn>
--}}
@props(['aksi' => null, 'ref' => '', 'tone' => 'stone', 'confirm' => null, 'url' => null, 'method' => 'POST', 'fields' => []])
@php
    $tones = [
        'emerald' => 'bg-emerald-600 text-white hover:bg-emerald-700',
        'orange'  => 'bg-orange-600 text-white hover:bg-orange-700',
        'red'     => 'border border-red-200 bg-white text-red-600 hover:bg-red-50',
        'stone'   => 'border border-stone-200 bg-white text-stone-700 hover:border-orange-300 hover:text-orange-600',
    ];
@endphp
<form method="POST" action="{{ $url ?? route('admin.aksi', $aksi) }}" class="inline"
      @if ($confirm) onsubmit="return confirm(@js($confirm))" @endif>
    @csrf
    @if (strtoupper($method) !== 'POST') @method($method) @endif
    @unless ($url) <input type="hidden" name="ref" value="{{ $ref }}"> @endunless
    @foreach ($fields as $nama => $nilai)
        <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
    @endforeach
    <button type="submit" class="rounded-2xl px-3.5 py-1.5 text-xs font-medium shadow-sm transition {{ $tones[$tone] ?? $tones['stone'] }}">{{ $slot }}</button>
</form>
