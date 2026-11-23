<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

// Otomatis terdeteksi Laravel 11 (App\Models\Product -> App\Policies\ProductPolicy)
class ProductPolicy
{
    // Penjual hanya boleh mengubah produk milik tokonya sendiri
    public function update(User $user, Product $product): bool
    {
        return $user->store !== null && $user->store->id === $product->store_id;
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->update($user, $product);
    }
}
