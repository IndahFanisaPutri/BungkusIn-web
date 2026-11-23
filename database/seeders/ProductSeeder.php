<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $cat = Category::pluck('id', 'slug'); // ['roti-bakery' => 1, ...]

        // Toko 1: milik merchant@bungkusin.com (dibuat di DatabaseSeeder)
        $store1 = User::where('email', 'merchant@bungkusin.com')->firstOrFail()->store;

        // Toko 2 & 3: sampel tambahan agar katalog terlihat ramai
        $store2 = $this->makeStore('dapur.sari@bungkusin.com', 'Siti Sari', [
            'name' => 'Dapur Sari Katering', 'address' => 'Jl. Sudirman No. 21, Padang',
            'phone' => '081311110002', 'pickup_start' => '19:00:00', 'pickup_end' => '21:30:00',
        ]);
        $store3 = $this->makeStore('kuebasah.ratna@bungkusin.com', 'Ibu Ratna', [
            'name' => 'Kue Basah Ibu Ratna', 'address' => 'Jl. Pondok No. 5, Padang',
            'phone' => '081311110003', 'pickup_start' => '16:00:00', 'pickup_end' => '18:00:00',
        ]);

        $items = [
            // [store, category slug, nama, deskripsi, harga asli, diskon %, stok]
            [$store1, 'roti-bakery', 'Paket Roti Tawar & Roti Manis', 'Campuran roti tawar dan roti manis hasil panggang pagi ini.', 60000, 60, 10],
            [$store1, 'roti-bakery', 'Roti Sobek Cokelat Keju', 'Roti sobek lembut isi cokelat dan keju.', 18000, 50, 12],
            [$store1, 'pastry-cake', 'Croissant Butter', 'Croissant renyah dengan butter asli.', 25000, 50, 8],
            [$store2, 'makanan-siap-saji', 'Nasi Kotak Ayam Bakar', 'Nasi, ayam bakar, lalapan, dan sambal.', 35000, 60, 15],
            [$store2, 'makanan-siap-saji', 'Paket Nasi Rendang', 'Nasi putih dengan rendang daging sapi dan sayur.', 40000, 50, 6],
            [$store2, 'kue-basah', 'Lemper Ayam (isi 5)', 'Lemper ketan isi ayam suwir.', 20000, 55, 9],
            [$store3, 'kue-basah', 'Aneka Kue Basah (isi 6)', 'Risoles, onde-onde, dan kue lapis pilihan.', 24000, 70, 20],
            [$store3, 'pastry-cake', 'Brownies Kukus Potong', 'Brownies kukus cokelat pekat, 8 potong.', 30000, 60, 7],
            [$store3, 'kue-basah', 'Kue Lapis Legit Mini', 'Kue lapis lembut dan manis.', 28000, 65, 0], // contoh stok habis (tidak tampil di katalog)
        ];

        foreach ($items as [$store, $slug, $name, $desc, $price, $percent, $stock]) {
            // discount_price dihitung otomatis oleh hook saving() di model Product
            Product::updateOrCreate(
                ['store_id' => $store->id, 'name' => $name],
                [
                    'category_id'      => $cat[$slug],
                    'description'      => $desc,
                    'original_price'   => $price,
                    'discount_percent' => $percent,
                    'stock'            => $stock,
                    'is_available'     => true,
                ]
            );
        }
    }

    private function makeStore(string $email, string $ownerName, array $storeData): Store
    {
        $user = User::updateOrCreate(['email' => $email], [
            'name' => $ownerName, 'role' => 'merchant', 'phone' => $storeData['phone'], 'password' => 'password',
        ]);

        return Store::updateOrCreate(['user_id' => $user->id], $storeData + ['verification_status' => 'approved']);
    }
}
