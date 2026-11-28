<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // TABEL 4: orders (Pemesanan Laundry) - API #65, #66, #67
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 20)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', [
                'pending',         // menunggu persetujuan admin
                'accepted',        // diterima admin
                'rejected',        // ditolak admin
                'in_process',      // sedang dicuci
                'washing',         // proses pencucian
                'drying',          // proses pengeringan
                'ironing',         // proses setrika
                'ready',           // siap diambil
                'completed',       // selesai
                'cancelled',       // dibatalkan
            ])->default('pending');
            $table->enum('payment_status', [
                'unpaid', 'paid', 'refunded'
            ])->default('unpaid');
            $table->string('payment_method', 30)->nullable();
            $table->decimal('total_weight_kg', 8, 2)->default(0);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->text('pickup_address')->nullable();
            $table->text('delivery_address')->nullable();
            $table->datetime('pickup_at')->nullable();
            $table->datetime('estimated_done_at')->nullable();
            $table->datetime('completed_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->text('user_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('order_code');
            $table->index(['user_id', 'status']);
            $table->index(['admin_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
