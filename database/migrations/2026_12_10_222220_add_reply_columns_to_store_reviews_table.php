<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_reviews')) {
            return;
        }

        Schema::table('store_reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('store_reviews', 'reply')) {
                $table->text('reply')->nullable()->after('comment');
            }

            if (! Schema::hasColumn('store_reviews', 'replied_at')) {
                $table->timestamp('replied_at')->nullable()->after('reply');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('store_reviews')) {
            return;
        }

        Schema::table('store_reviews', function (Blueprint $table) {
            $cols = array_filter(['reply', 'replied_at'], fn ($col) => Schema::hasColumn('store_reviews', $col));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};