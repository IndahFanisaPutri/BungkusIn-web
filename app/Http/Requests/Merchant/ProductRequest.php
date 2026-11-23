<?php

namespace App\Http\Requests\Merchant;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    // Hanya user yang sudah punya toko yang boleh mengelola produk
    public function authorize(): bool
    {
        return $this->user()?->store !== null;
    }

    public function rules(): array
    {
        return [
            'name'             => ['required', 'string', 'max:255'],
            'category_id'      => ['required', 'integer', 'exists:categories,id'],
            'description'      => ['nullable', 'string', 'max:1000'],
            'original_price'   => ['required', 'integer', 'min:1000', 'max:10000000'],
            'discount_percent' => ['required', 'integer', 'between:'.Product::MIN_DISCOUNT.','.Product::MAX_DISCOUNT],
            'stock'            => ['required', 'integer', 'min:0', 'max:10000'],
            'is_available'     => ['nullable', 'boolean'],
            'image'            => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // maks 2 MB
            'remove_image'     => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'             => 'nama produk',
            'category_id'      => 'kategori',
            'description'      => 'deskripsi',
            'original_price'   => 'harga asli',
            'discount_percent' => 'persentase diskon',
            'stock'            => 'stok',
            'image'            => 'foto produk',
        ];
    }

    public function messages(): array
    {
        return [
            'discount_percent.between' => 'Diskon harus antara '.Product::MIN_DISCOUNT.'% sampai '.Product::MAX_DISCOUNT.'%.',
            'image.max'                => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
