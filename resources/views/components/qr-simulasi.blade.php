{{--
    Pola menyerupai QR Code yang dibuat deterministik dari kode tiket (21x21 modul).
    CATATAN: ini SIMULASI TAMPILAN dan belum dapat dipindai. Untuk QR sungguhan pasang
    simplesoftwareio/simple-qrcode (PHP) atau qrcode.js, lalu ganti isi komponen ini.
--}}
@props(['kode'])
@php
    $n = 21;
    $gelap = [];
    for ($y = 0; $y < $n; $y++) {
        for ($x = 0; $x < $n; $x++) {
            $tl = $x < 7 && $y < 7;
            $tr = $x >= $n - 7 && $y < 7;
            $bl = $x < 7 && $y >= $n - 7;

            if ($tl || $tr || $bl) {
                // Pola "finder" di tiga sudut
                $lx = $tr ? $x - ($n - 7) : $x;
                $ly = $bl ? $y - ($n - 7) : $y;
                $isi = $lx === 0 || $lx === 6 || $ly === 0 || $ly === 6 || ($lx >= 2 && $lx <= 4 && $ly >= 2 && $ly <= 4);
            } elseif (($x < 8 && $y < 8) || ($x >= $n - 8 && $y < 8) || ($x < 8 && $y >= $n - 8)) {
                $isi = false; // area pemisah
            } else {
                $isi = (crc32($kode.':'.$x.':'.$y) & 1) === 1;
            }

            if ($isi) { $gelap[] = [$x, $y]; }
        }
    }
@endphp
<svg {{ $attributes->merge(['class' => 'h-40 w-40']) }} viewBox="-1 -1 {{ $n + 2 }} {{ $n + 2 }}" shape-rendering="crispEdges" role="img" aria-label="Kode QR tiket {{ $kode }}">
    <rect x="-1" y="-1" width="{{ $n + 2 }}" height="{{ $n + 2 }}" fill="#fff"/>
    @foreach ($gelap as [$x, $y])
        <rect x="{{ $x }}" y="{{ $y }}" width="1" height="1" fill="#1c1917"/>
    @endforeach
</svg>
