<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tạo bảng sổ địa chỉ giao hàng, danh sách yêu thích và đánh giá sản phẩm.
    public function up(): void
    {
        if (! Schema::hasTable('user_addresses')) {
            Schema::create('user_addresses', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->index('user_addresses_user_id_index');
                $table->string('receiver_name', 100);
                $table->string('receiver_phone', 15);
                $table->string('province', 100);
                $table->string('district', 100);
                $table->string('ward', 100);
                $table->string('address_detail', 255);
                $table->boolean('is_default')->default(false);
                $table->timestamps();

                $table->index(['user_id', 'is_default'], 'user_addresses_user_default_index');

                if (Schema::hasTable('users')) {
                    $table->foreign('user_id', 'fk_user_addresses_user')
                        ->references('id')
                        ->on('users')
                        ->cascadeOnDelete();
                }
            });
        }

        if (! Schema::hasTable('wishlists')) {
            Schema::create('wishlists', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('product_id')->index('wishlists_product_id_index');
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['user_id', 'product_id'], 'wishlists_user_product_unique');

                if (Schema::hasTable('users')) {
                    $table->foreign('user_id', 'fk_wishlists_user')
                        ->references('id')
                        ->on('users')
                        ->cascadeOnDelete();
                }

                if (Schema::hasTable('products')) {
                    $table->foreign('product_id', 'fk_wishlists_product')
                        ->references('id')
                        ->on('products')
                        ->cascadeOnDelete();
                }
            });
        }

        if (! Schema::hasTable('reviews')) {
            Schema::create('reviews', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->index('reviews_user_id_index');
                $table->unsignedBigInteger('product_id')->index('reviews_product_id_index');
                $table->unsignedBigInteger('order_id')->nullable()->index('reviews_order_id_index');
                $table->unsignedBigInteger('order_item_id')->nullable()->unique('reviews_order_item_id_unique');
                $table->unsignedTinyInteger('rating');
                $table->text('comment')->nullable();
                $table->longText('images')->nullable();
                $table->boolean('status')->default(true);
                $table->timestamps();

                $table->index(['product_id', 'status', 'created_at'], 'reviews_product_status_created_index');

                if (Schema::hasTable('users')) {
                    $table->foreign('user_id', 'fk_reviews_user')
                        ->references('id')
                        ->on('users')
                        ->cascadeOnDelete();
                }

                if (Schema::hasTable('products')) {
                    $table->foreign('product_id', 'fk_reviews_product')
                        ->references('id')
                        ->on('products')
                        ->cascadeOnDelete();
                }

                if (Schema::hasTable('orders')) {
                    $table->foreign('order_id', 'fk_reviews_order')
                        ->references('id')
                        ->on('orders')
                        ->nullOnDelete();
                }

                if (Schema::hasTable('order_items')) {
                    $table->foreign('order_item_id', 'fk_reviews_order_item')
                        ->references('id')
                        ->on('order_items')
                        ->nullOnDelete();
                }
            });
        }
    }

    // Xóa các bảng mở rộng theo thứ tự ngược lại.
    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('wishlists');
        Schema::dropIfExists('user_addresses');
    }
};
