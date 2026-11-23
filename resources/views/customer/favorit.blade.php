@extends('layouts.app')
@section('title', 'Toko Favorit')

@section('content')
    <div class="flex flex-col gap-1">
        <h1 class="text-3xl font-bold text-stone-900">Toko Favorit</h1>
        <p class="text-stone-500">Pantau toko roti &amp; kafe langganan Anda dan jangan lewatkan paket surplusnya.</p>
    </div>

    {{-- ====== FAVORIT ====== --}}
    <section class="mt-6">
        @if ($favorit->isEmpty())
            <div class="rounded-3xl border border-dashed border-stone-300 bg-white px-6 py-14 text-center">
                <p class="text-5xl" aria-hidden="true"></p>
                <p class="mt-3 text-lg font-bold text-stone-900">Belum ada toko favorit</p>
                <p class="text-sm text-stone-500">Tekan ikon hati pada toko di bawah untuk menyimpannya di sini.</p>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($favorit as $t)
                    @include('customer._toko-card', ['t' => $t, 'fav' => true])
                @endforeach
            </div>
        @endif
    </section>

    {{-- ====== REKOMENDASI ====== --}}
    @if ($rekomendasi->isNotEmpty())
        <section class="mt-10">
            <h2 class="text-xl font-bold text-stone-900">Toko Lain di Sekitar Anda</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($rekomendasi as $t)
                    @include('customer._toko-card', ['t' => $t, 'fav' => false])
                @endforeach
            </div>
        </section>
    @endif
@endsection
