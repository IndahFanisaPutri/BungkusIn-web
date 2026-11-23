<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Roti & Bakery', 'Pastry & Cake', 'Kue Basah', 'Makanan Siap Saji'] as $name) {
            // updateOrCreate -> aman dijalankan berulang kali
            Category::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
