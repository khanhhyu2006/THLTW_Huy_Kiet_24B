<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tạo bảng payments và voucher_usages phục vụ thanh toán và giới hạn lượt dùng mã giảm giá.
    public function up(): void
    {
        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('order_id')->index('payments_order_id_index');
                $table->string('provider', 30)->default('cod');
                $table->string('transaction_code', 100)->nullable()->unique('payments_transaction_code_unique');
                $table->decimal('amount', 12, 2);
                $table->string('status', 20)->default('pending')->index('payments_status_index');
                $table->longText('payload')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();

                if (Schema::hasTable('orders')) {
                    $table->foreign('order_id', 'fk_payments_order')
                        ->references('id')
                        ->on('orders')
                        ->cascadeOnDelete();
                }
            });
        }

        if (! Schema::hasTable('voucher_usages')) {
            Schema::create('voucher_usages', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('voucher_id');
                $table->unsignedBigInteger('user_id')->nullable()->index('voucher_usages_user_id_index');
                $table->unsignedBigInteger('order_id')->unique('voucher_usages_order_id_unique');
                $table->decimal('discount_amount', 12, 2)->default(0);
                $table->timestamp('used_at')->useCurrent();

                $table->index(['voucher_id', 'user_id'], 'voucher_usages_voucher_user_index');

                if (Schema::hasTable('vouchers')) {
                    $table->foreign('voucher_id', 'fk_voucher_usages_voucher')
                        ->references('id')
                        ->on('vouchers')
                        ->cascadeOnDelete();
                }

                if (Schema::hasTable('users')) {
                    $table->foreign('user_id', 'fk_voucher_usages_user')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                }

                if (Schema::hasTable('orders')) {
                    $table->foreign('order_id', 'fk_voucher_usages_order')
                        ->references('id')
                        ->on('orders')
                        ->cascadeOnDelete();
                }
            });
        }
    }

    // Xóa bảng voucher_usages và payments khi hoàn tác migration.
    public function down(): void
    {
        Schema::dropIfExists('voucher_usages');
        Schema::dropIfExists('payments');
    }
};
