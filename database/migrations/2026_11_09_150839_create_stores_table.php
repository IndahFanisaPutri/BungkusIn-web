<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Aman dijalankan ulang: jangan menimpa tabel yang sudah ada.
        if (Schema::hasTable('stores')) {
            // Tabel "stores" versi lama (Minggu sebelumnya) tidak punya kolom is_open.
            if (! Schema::hasColumn('stores', 'is_open')) {
                throw new RuntimeException(
                    'Tabel "stores" versi lama terdeteksi. Skema berubah, jalankan: php artisan migrate:fresh --seed'
                );
            }

            return;
        }

        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            // unique() -> satu user hanya boleh punya satu toko (relasi 1:1)
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('address');
            $table->string('phone', 20)->nullable();
            $table->boolean('is_open')->default(true);
            // pending | approved | rejected | suspended
            $table->string('verification_status', 20)->default('pending')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
