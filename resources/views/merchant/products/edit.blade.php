@extends('layouts.app')
@section('title', 'Ubah Produk — BungkusIn')

@section('content')
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('merchant.products.index') }}" class="text-sm text-stone-500 hover:text-orange-600">&larr; Kembali ke daftar produk</a>
        <h1 class="mt-2 text-2xl font-bold text-stone-900">Ubah Produk</h1>

        <div class="mt-6 rounded-3xl border border-stone-200/70 bg-white p-6 sm:p-8">
            @include('merchant.products._form', [
                'action'     => route('merchant.products.update', $product),
                'categories' => $categories,
                'product'    => $product,
            ])
        </div>
    </div>
@endsection
