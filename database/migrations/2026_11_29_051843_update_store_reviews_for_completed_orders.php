<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_reviews')) {
            Schema::create('store_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('ticket_code', 64)->nullable();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->string('order_code', 64)->nullable();
                $table->json('purchased_items')->nullable();
                $table->string('reviewer_name', 100)->nullable();
                $table->unsignedTinyInteger('rating');
                $table->text('comment')->nullable();
                $table->timestamps();

                $table->index(['store_id', 'created_at']);
                $table->index(['store_id', 'user_id']);
                $table->unique(['store_id', 'user_id', 'ticket_code'], 'store_reviews_store_user_ticket_unique');
            });

            return;
        }

        Schema::table('store_reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('store_reviews', 'ticket_code')) {
                $table->string('ticket_code', 64)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('store_reviews', 'order_id')) {
                $table->unsignedBigInteger('order_id')->nullable()->after('ticket_code');
            }
            if (! Schema::hasColumn('store_reviews', 'order_code')) {
                $table->string('order_code', 64)->nullable()->after('order_id');
            }
            if (! Schema::hasColumn('store_reviews', 'purchased_items')) {
                $table->json('purchased_items')->nullable()->after('order_code');
            }
        });

        try {
            Schema::table('store_reviews', function (Blueprint $table) {
                $table->dropUnique('store_reviews_store_id_user_id_unique');
            });
        } catch (\Throwable) {
            // abaikan jika index lama tidak ada
        }

        try {
            Schema::table('store_reviews', function (Blueprint $table) {
                $table->unique(['store_id', 'user_id', 'ticket_code'], 'store_reviews_store_user_ticket_unique');
            });
        } catch (\Throwable) {
            // abaikan jika index sudah ada
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('store_reviews');
    }
};