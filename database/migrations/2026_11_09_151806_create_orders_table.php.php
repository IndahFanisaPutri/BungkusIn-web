<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_id')->unique();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('customer_name')->default('Pelanggan');
                $table->string('customer_email')->nullable();
                $table->string('customer_phone')->nullable();
                $table->string('payment_method')->nullable();
                $table->string('midtrans_transaction_id')->nullable();
                $table->string('midtrans_status')->nullable();
                $table->string('snap_token')->nullable();
                $table->unsignedInteger('subtotal')->default(0);
                $table->unsignedInteger('discount_amount')->default(0);
                $table->unsignedInteger('total_amount')->default(0);
                $table->string('status')->default('pending');
                $table->json('tickets_payload')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });

            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'order_id')) {
                $table->string('order_id')->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('orders', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('order_id');
            }
            if (! Schema::hasColumn('orders', 'customer_name')) {
                $table->string('customer_name')->default('Pelanggan')->after('user_id');
            }
            if (! Schema::hasColumn('orders', 'customer_email')) {
                $table->string('customer_email')->nullable()->after('customer_name');
            }
            if (! Schema::hasColumn('orders', 'customer_phone')) {
                $table->string('customer_phone')->nullable()->after('customer_email');
            }
            if (! Schema::hasColumn('orders', 'payment_method')) {
                $table->string('payment_method')->nullable()->after('customer_phone');
            }
            if (! Schema::hasColumn('orders', 'midtrans_transaction_id')) {
                $table->string('midtrans_transaction_id')->nullable()->after('payment_method');
            }
            if (! Schema::hasColumn('orders', 'midtrans_status')) {
                $table->string('midtrans_status')->nullable()->after('midtrans_transaction_id');
            }
            if (! Schema::hasColumn('orders', 'snap_token')) {
                $table->string('snap_token')->nullable()->after('midtrans_status');
            }
            if (! Schema::hasColumn('orders', 'subtotal')) {
                $table->unsignedInteger('subtotal')->default(0)->after('snap_token');
            }
            if (! Schema::hasColumn('orders', 'discount_amount')) {
                $table->unsignedInteger('discount_amount')->default(0)->after('subtotal');
            }
            if (! Schema::hasColumn('orders', 'total_amount')) {
                $table->unsignedInteger('total_amount')->default(0)->after('discount_amount');
            }
            if (! Schema::hasColumn('orders', 'status')) {
                $table->string('status')->default('pending')->after('total_amount');
            }
            if (! Schema::hasColumn('orders', 'tickets_payload')) {
                $table->json('tickets_payload')->nullable()->after('status');
            }
            if (! Schema::hasColumn('orders', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('tickets_payload');
            }
        });
    }

    public function down(): void
    {
        //
    }
};