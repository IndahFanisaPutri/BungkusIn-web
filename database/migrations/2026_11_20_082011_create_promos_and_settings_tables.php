<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });

            DB::table('settings')->insert([
                'key'        => 'komisi_platform',
                'value'      => '10',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (! Schema::hasTable('promos')) {
            Schema::create('promos', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('title', 100);
                $table->unsignedTinyInteger('discount_percent')->default(50);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            DB::table('promos')->insert([
                'code'             => 'HEMAT50',
                'title'            => 'Diskon 50% Paket Surplus Pertama',
                'discount_percent' => 50,
                'is_active'        => true,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('promos');
        Schema::dropIfExists('settings');
    }
};