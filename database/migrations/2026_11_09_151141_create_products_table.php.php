<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            if (! Schema::hasColumn('products', 'surplus_price')) {
                throw new RuntimeException(
                    'Tabel "products" versi lama terdeteksi. Skema berubah, jalankan: php artisan migrate:fresh --seed'
                );
            }

            return;
        }

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('category', 40)->index();               // slug: roti-pastry, kafe-minuman, ...
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('original_price');              // Rupiah
            $table->unsignedTinyInteger('discount_percentage');     // 50 - 70
            $table->unsignedInteger('surplus_price');               // dihitung otomatis oleh model
            $table->unsignedInteger('stock')->default(0);
            $table->dateTime('pickup_deadline')->index();
            $table->string('photo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Pengaman tambahan di level database (MySQL 8.0.16+ / MariaDB 10.2+).
        // Gagal diam-diam di versi lama; validasi aplikasi + model tetap menjaga rentang 50-70.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            try {
                DB::statement('ALTER TABLE products ADD CONSTRAINT products_discount_range CHECK (discount_percentage BETWEEN 50 AND 70)');
            } catch (Throwable) {
                // dilewati
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
