@extends('layouts.app')
@section('title', 'Bantuan')

@section('content')
    @php
        $langkah = [
            ['1', '🛍️', 'Pilih Paket', 'Telusuri katalog sisa harian, pilih paket makanan surplus dari toko terdekat dengan diskon 50% – 70%.'],
            ['2', '💳', 'Bayar Online', 'Selesaikan pembayaran lewat QRIS, e-wallet, atau virtual account. Tiket pick-up langsung terbit.'],
            ['3', '🎫', 'Self Pick-Up di Toko', 'Datang ke toko sebelum batas waktu, tunjukkan kode tiket kepada kasir, dan bawa pulang makananmu.'],
        ];
        $faq = [
            ['Apakah makanan surplus masih layak dikonsumsi?', 'Ya. Surplus adalah makanan berkualitas baik yang tidak terjual pada hari itu. Toko mitra wajib menjaga kelayakan, dan setiap paket mencantumkan batas waktu pengambilan.'],
            ['Bagaimana cara mengambil pesanan?', 'Buka menu Tiket Saya, lalu tunjukkan kode tiket (atau QR) kepada kasir. Pesanan hanya dapat diambil sebelum batas waktu yang tertera.'],
            ['Bagaimana jika saya terlambat mengambil?', 'Tiket otomatis kedaluwarsa setelah batas waktu karena makanan harus segera dikonsumsi. Pastikan Anda tiba sebelum toko menutup jendela pick-up.'],
            ['Metode pembayaran apa saja yang tersedia?', 'QRIS, GoPay, DANA, serta virtual account BCA, BRI, dan Mandiri melalui Midtrans.'],
            ['Apakah ada pengiriman?', 'Tidak. BungkusIn menggunakan sistem self pick-up agar harga tetap hemat dan jejak karbon lebih rendah.'],
            ['Bagaimana cara memakai voucher?', 'Masukkan kode voucher (misalnya HEMAT50) pada halaman Keranjang sebelum membayar. Perhatikan syarat minimal belanja.'],
            ['Bagaimana cara menjadi mitra?', 'Klik "Daftar Jadi Mitra", isi data toko Anda, dan tunggu verifikasi dari tim BungkusIn.'],
        ];
    @endphp

    <div class="flex flex-col gap-1">
        <h1 class="text-3xl font-bold text-stone-900">Pusat Bantuan</h1>
        <p class="text-stone-500">Semua yang perlu Anda tahu untuk mulai menyelamatkan makanan.</p>
    </div>

    {{-- ====== CARA KERJA ====== --}}
    <section id="cara-kerja" class="mt-6 scroll-mt-24 rounded-3xl bg-linear-to-br from-[#F8E5D1] to-[#F3D5B5] p-6 shadow-sm sm:p-8">
        <h2 class="text-2xl font-bold text-stone-900">Cara Kerja BungkusIn</h2>
        <p class="mt-1 text-stone-700">Tiga langkah mudah dari layar ke meja makan.</p>

        <ol class="mt-6 grid gap-4 md:grid-cols-3">
            @foreach ($langkah as [$no, $ikon, $judul, $isi])
                <li class="relative rounded-3xl bg-white/80 p-6 shadow-sm">
                    <span class="absolute -top-3 left-6 grid h-8 w-8 place-items-center rounded-full bg-orange-600 text-sm font-bold text-white shadow-sm">{{ $no }}</span>
                    <p class="text-4xl" aria-hidden="true">{{ $ikon }}</p>
                    <h3 class="mt-3 text-lg font-bold text-stone-900">{{ $judul }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-stone-600">{{ $isi }}</p>
                </li>
            @endforeach
        </ol>

        <a href="{{ route('katalog.index') }}" class="mt-6 inline-flex rounded-full bg-orange-800 px-7 py-3 font-medium text-white shadow-sm transition hover:bg-orange-900">Mulai Cari Makanan</a>
    </section>

    {{-- ====== FAQ (akordeon) ====== --}}
    <section id="faq" class="mt-10 scroll-mt-24">
        <h2 class="text-2xl font-bold text-stone-900">Pertanyaan yang Sering Diajukan</h2>
        <div class="mt-4 space-y-3">
            @foreach ($faq as $i => [$tanya, $jawab])
                <details class="group rounded-3xl border border-stone-200 bg-white shadow-sm open:border-orange-300" @if ($i === 0) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-6 py-4 font-bold text-stone-900 [&::-webkit-details-marker]:hidden">
                        {{ $tanya }}
                        <x-ikon nama="chevron" class="h-5 w-5 shrink-0 text-stone-400 transition group-open:rotate-180 group-open:text-orange-600" />
                    </summary>
                    <p class="px-6 pb-5 text-sm leading-relaxed text-stone-600">{{ $jawab }}</p>
                </details>
            @endforeach
        </div>
    </section>

    

    {{-- ====== KONTAK & KEBIJAKAN ====== --}}
    <section class="mt-10 grid gap-4 md:grid-cols-3">
        <div id="kontak" class="scroll-mt-24 rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
            <h3 class="font-bold text-stone-900">Hubungi Kami</h3>
            <p class="mt-2 text-sm text-stone-600">Ada kendala dengan pesanan? Tim kami siap membantu setiap hari 08.00 – 21.00 WIB.</p>
            <p class="mt-3 text-sm"><a href="mailto:halo@bungkusin.id" class="font-medium text-orange-600 hover:text-orange-700">halo@bungkusin.id</a></p>
        </div>
        <div id="privasi" class="scroll-mt-24 rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
            <h3 class="font-bold text-stone-900">Privacy Policy</h3>
            <p class="mt-2 text-sm text-stone-600">Kami hanya memakai data Anda untuk memproses pesanan dan tiket pick-up, dan tidak menjualnya kepada pihak ketiga.</p>
        </div>
        <div id="syarat" class="scroll-mt-24 rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
            <h3 class="font-bold text-stone-900">Terms &amp; Ketentuan</h3>
            <p class="mt-2 text-sm text-stone-600">Makanan surplus harus dikonsumsi pada hari yang sama. Pesanan yang tidak diambil sebelum batas waktu tidak dapat dikembalikan.</p>
        </div>
    </section>
@endsection
