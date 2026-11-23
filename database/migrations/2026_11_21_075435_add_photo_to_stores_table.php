<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stores')) {
            return;
        }

        if (! Schema::hasColumn('stores', 'photo')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->string('photo')->nullable()->after('address');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('stores') && Schema::hasColumn('stores', 'photo')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->dropColumn('photo');
            });
        }
    }
};