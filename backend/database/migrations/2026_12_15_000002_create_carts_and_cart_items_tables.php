<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tạo bảng carts và cart_items phục vụ giỏ hàng đầy đủ CRUD.
    public function up(): void
    {
        if (! Schema::hasTable('carts')) {
            Schema::create('carts', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->unique('carts_user_id_unique');
                $table->string('session_token', 64)->nullable()->unique('carts_session_token_unique');
                $table->unsignedBigInteger('voucher_id')->nullable()->index('carts_voucher_id_index');
                $table->timestamps();

                if (Schema::hasTable('users')) {
                    $table->foreign('user_id', 'fk_carts_user')
                        ->references('id')
                        ->on('users')
                        ->cascadeOnDelete();
                }

                if (Schema::hasTable('vouchers')) {
                    $table->foreign('voucher_id', 'fk_carts_voucher')
                        ->references('id')
                        ->on('vouchers')
                        ->nullOnDelete();
                }
            });
        }

        if (! Schema::hasTable('cart_items')) {
            Schema::create('cart_items', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('cart_id')->index('cart_items_cart_id_index');
                $table->unsignedBigInteger('product_id')->index('cart_items_product_id_index');
                $table->unsignedBigInteger('product_variant_id')->nullable()->index('cart_items_variant_id_index');
                // Lưu product_variant_id ?? 0 để đảm bảo UNIQUE hoạt động ngay cả khi product_variant_id IS NULL.
                $table->unsignedBigInteger('variant_key')->default(0);
                $table->unsignedInteger('quantity')->default(1);
                $table->boolean('is_selected')->default(true);
                $table->timestamps();

                $table->unique(['cart_id', 'product_id', 'variant_key'], 'cart_items_cart_product_variant_unique');

                $table->foreign('cart_id', 'fk_cart_items_cart')
                    ->references('id')
                    ->on('carts')
                    ->cascadeOnDelete();

                if (Schema::hasTable('products')) {
                    $table->foreign('product_id', 'fk_cart_items_product')
                        ->references('id')
                        ->on('products')
                        ->cascadeOnDelete();
                }

                if (Schema::hasTable('product_variants')) {
                    $table->foreign('product_variant_id', 'fk_cart_items_variant')
                        ->references('id')
                        ->on('product_variants')
                        ->cascadeOnDelete();
                }
            });
        }
    }

    // Xóa bảng cart_items trước rồi mới xóa carts để đảm bảo ràng buộc khóa ngoại.
    public function down(): void
    {
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
