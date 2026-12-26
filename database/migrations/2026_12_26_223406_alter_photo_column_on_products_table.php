<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        if (Schema::hasColumn('products', 'photo')) {
            Schema::table('products', function (Blueprint $table) {
                $table->longText('photo')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        if (Schema::hasColumn('products', 'photo')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('photo', 255)->nullable()->change();
            });
        }
    }
};