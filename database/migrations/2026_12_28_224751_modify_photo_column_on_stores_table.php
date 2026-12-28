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

        Schema::table('stores', function (Blueprint $table) {
            foreach (['photo', 'foto', 'image', 'avatar'] as $col) {
                if (Schema::hasColumn('stores', $col)) {
                    $table->longText($col)->nullable()->change();
                }
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('stores')) {
            return;
        }

        Schema::table('stores', function (Blueprint $table) {
            foreach (['photo', 'foto', 'image', 'avatar'] as $col) {
                if (Schema::hasColumn('stores', $col)) {
                    $table->string($col, 255)->nullable()->change();
                }
            }
        });
    }
};