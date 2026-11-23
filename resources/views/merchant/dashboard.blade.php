@extends('layouts.app')
@section('title', 'Dashboard Mitra — BungkusIn')

@section('content')
    @php $store = auth()->user()->store; @endphp

    <div class="rounded-3xl border border-stone-200/70 bg-white p-8">
        <h1 class="text-2xl font-bold text-stone-900">Halo, {{ auth()->user()->name }}</h1>

        @if ($store)
            <p class="mt-1 text-stone-500">{{ $store->name }}</p>
            <p class="mt-4 text-sm">
                Status verifikasi:
                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium
                    {{ $store->isApproved() ? 'bg-emerald-100 text-emerald-700' : ($store->verification_status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                    {{ ucfirst($store->verification_status) }}
                </span>
            </p>
            <a href="{{ route('merchant.products.index') }}"
               class="mt-6 inline-flex rounded-full bg-orange-600 px-6 py-2.5 font-medium text-white shadow-lg shadow-orange-600/25 hover:bg-orange-700">
                Kelola Produk &amp; Stok
            </a>
        @else
            <p class="mt-2 text-stone-500">Profil toko Anda belum tersedia. Hubungi admin.</p>
        @endif
    </div>
@endsection
