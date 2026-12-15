<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Nâng cấp các bảng sản phẩm biến thể, voucher, đơn hàng và giao dịch kho hiện có.
    public function up(): void
    {
        $this->upgradeProductVariants();
        $this->upgradeVouchers();
        $this->upgradeOrders();
        $this->upgradeOrderItems();
        $this->upgradeOrderStatusHistories();
        $this->upgradeStockTransactions();
    }

    // Hoàn tác các cột, chỉ mục và khóa ngoại đã bổ sung (có kiểm tra an toàn).
    public function down(): void
    {
        $this->downgradeStockTransactions();
        $this->downgradeOrderStatusHistories();
        $this->downgradeOrderItems();
        $this->downgradeOrders();
        $this->downgradeVouchers();
        $this->downgradeProductVariants();
    }

    private function upgradeProductVariants(): void
    {
        if (! Schema::hasTable('product_variants')) {
            return;
        }

        if (! Schema::hasColumn('product_variants', 'deleted_at')) {
            Schema::table('product_variants', function (Blueprint $table): void {
                $table->softDeletes();
            });
        }

        if (! $this->hasIndex('product_variants', 'product_variants_product_color_size_unique')) {
            Schema::table('product_variants', function (Blueprint $table): void {
                $table->unique(['product_id', 'color', 'size'], 'product_variants_product_color_size_unique');
            });
        }
    }

    private function upgradeVouchers(): void
    {
        if (! Schema::hasTable('vouchers')) {
            return;
        }

        if (! Schema::hasColumn('vouchers', 'per_user_limit')) {
            Schema::table('vouchers', function (Blueprint $table): void {
                $table->unsignedInteger('per_user_limit')->default(1)->after('usage_limit');
            });
        }

        if (! Schema::hasColumn('vouchers', 'deleted_at')) {
            Schema::table('vouchers', function (Blueprint $table): void {
                $table->softDeletes();
            });
        }
    }

    private function upgradeOrders(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'voucher_code')) {
                $table->string('voucher_code', 50)->nullable()->after('voucher_id');
            }
            if (! Schema::hasColumn('orders', 'shipping_provider')) {
                $table->string('shipping_provider', 50)->nullable()->after('order_status');
            }
            if (! Schema::hasColumn('orders', 'tracking_code')) {
                $table->string('tracking_code', 100)->nullable()->after('shipping_provider');
            }
            if (! Schema::hasColumn('orders', 'cancel_reason')) {
                $table->string('cancel_reason', 255)->nullable()->after('note');
            }
            if (! Schema::hasColumn('orders', 'cancelled_by')) {
                $table->unsignedBigInteger('cancelled_by')->nullable()->after('cancel_reason');
            }
            if (! Schema::hasColumn('orders', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
            }
            if (! Schema::hasColumn('orders', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('cancelled_at');
            }
            if (! Schema::hasColumn('orders', 'shipped_at')) {
                $table->timestamp('shipped_at')->nullable()->after('paid_at');
            }
            if (! Schema::hasColumn('orders', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable()->after('shipped_at');
            }
            if (! Schema::hasColumn('orders', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('delivered_at');
            }
        });

        if (Schema::hasTable('users')
            && Schema::hasColumn('orders', 'cancelled_by')
            && ! $this->hasForeignKey('orders', 'fk_orders_cancelled_by')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->foreign('cancelled_by', 'fk_orders_cancelled_by')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (! $this->hasIndex('orders', 'orders_user_created_index')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->index(['user_id', 'created_at'], 'orders_user_created_index');
            });
        }

        if (! $this->hasIndex('orders', 'orders_status_created_index')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->index(['order_status', 'created_at'], 'orders_status_created_index');
            });
        }

        if (! $this->hasIndex('orders', 'orders_payment_status_index')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->index(['payment_status'], 'orders_payment_status_index');
            });
        }
    }

    private function upgradeOrderItems(): void
    {
        if (! Schema::hasTable('order_items')) {
            return;
        }

        Schema::table('order_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('order_items', 'product_name')) {
                $table->string('product_name', 255)->default('')->after('product_variant_id');
            }
            if (! Schema::hasColumn('order_items', 'product_thumbnail')) {
                $table->string('product_thumbnail', 255)->nullable()->after('product_name');
            }
            if (! Schema::hasColumn('order_items', 'variant_sku')) {
                $table->string('variant_sku', 50)->nullable()->after('product_thumbnail');
            }
            if (! Schema::hasColumn('order_items', 'variant_label')) {
                $table->string('variant_label', 100)->nullable()->after('variant_sku');
            }
            if (! Schema::hasColumn('order_items', 'original_price')) {
                $table->decimal('original_price', 12, 2)->nullable()->after('quantity');
            }
            if (! Schema::hasColumn('order_items', 'line_total')) {
                $table->decimal('line_total', 12, 2)->default(0)->after('unit_price');
            }
        });
    }

    private function upgradeOrderStatusHistories(): void
    {
        if (! Schema::hasTable('order_status_histories')) {
            return;
        }

        Schema::table('order_status_histories', function (Blueprint $table): void {
            if (! Schema::hasColumn('order_status_histories', 'from_status')) {
                $table->string('from_status', 30)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('order_status_histories', 'actor_role')) {
                $table->string('actor_role', 20)->default('system')->after('status');
            }
        });
    }

    private function upgradeStockTransactions(): void
    {
        if (! Schema::hasTable('stock_transactions')) {
            return;
        }

        if (! Schema::hasColumn('stock_transactions', 'order_id')) {
            Schema::table('stock_transactions', function (Blueprint $table): void {
                $table->unsignedBigInteger('order_id')->nullable()->after('user_id');
            });
        }

        if (! $this->hasIndex('stock_transactions', 'stock_transactions_order_id_index')) {
            Schema::table('stock_transactions', function (Blueprint $table): void {
                $table->index(['order_id'], 'stock_transactions_order_id_index');
            });
        }

        if (Schema::hasTable('orders')
            && Schema::hasColumn('stock_transactions', 'order_id')
            && ! $this->hasForeignKey('stock_transactions', 'fk_stock_transactions_order')) {
            Schema::table('stock_transactions', function (Blueprint $table): void {
                $table->foreign('order_id', 'fk_stock_transactions_order')
                    ->references('id')
                    ->on('orders')
                    ->nullOnDelete();
            });
        }
    }

    private function downgradeStockTransactions(): void
    {
        if (! Schema::hasTable('stock_transactions')) {
            return;
        }

        if ($this->hasForeignKey('stock_transactions', 'fk_stock_transactions_order')) {
            Schema::table('stock_transactions', function (Blueprint $table): void {
                $table->dropForeign('fk_stock_transactions_order');
            });
        }

        if ($this->hasIndex('stock_transactions', 'stock_transactions_order_id_index')) {
            Schema::table('stock_transactions', function (Blueprint $table): void {
                $table->dropIndex('stock_transactions_order_id_index');
            });
        }

        if (Schema::hasColumn('stock_transactions', 'order_id')) {
            Schema::table('stock_transactions', function (Blueprint $table): void {
                $table->dropColumn('order_id');
            });
        }
    }

    private function downgradeOrderStatusHistories(): void
    {
        if (! Schema::hasTable('order_status_histories')) {
            return;
        }

        $columns = array_values(array_filter(
            ['from_status', 'actor_role'],
            fn (string $col): bool => Schema::hasColumn('order_status_histories', $col)
        ));

        if ($columns !== []) {
            Schema::table('order_status_histories', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    private function downgradeOrderItems(): void
    {
        if (! Schema::hasTable('order_items')) {
            return;
        }

        $columns = array_values(array_filter(
            ['product_name', 'product_thumbnail', 'variant_sku', 'variant_label', 'original_price', 'line_total'],
            fn (string $col): bool => Schema::hasColumn('order_items', $col)
        ));

        if ($columns !== []) {
            Schema::table('order_items', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    private function downgradeOrders(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        if ($this->hasForeignKey('orders', 'fk_orders_cancelled_by')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->dropForeign('fk_orders_cancelled_by');
            });
        }

        foreach (['orders_user_created_index', 'orders_status_created_index', 'orders_payment_status_index'] as $index) {
            if ($this->hasIndex('orders', $index)) {
                Schema::table('orders', function (Blueprint $table) use ($index): void {
                    $table->dropIndex($index);
                });
            }
        }

        $columns = array_values(array_filter(
            [
                'voucher_code',
                'shipping_provider',
                'tracking_code',
                'cancel_reason',
                'cancelled_by',
                'cancelled_at',
                'paid_at',
                'shipped_at',
                'delivered_at',
                'completed_at',
            ],
            fn (string $col): bool => Schema::hasColumn('orders', $col)
        ));

        if ($columns !== []) {
            Schema::table('orders', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    private function downgradeVouchers(): void
    {
        if (! Schema::hasTable('vouchers')) {
            return;
        }

        if (Schema::hasColumn('vouchers', 'deleted_at')) {
            Schema::table('vouchers', function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasColumn('vouchers', 'per_user_limit')) {
            Schema::table('vouchers', function (Blueprint $table): void {
                $table->dropColumn('per_user_limit');
            });
        }
    }

    private function downgradeProductVariants(): void
    {
        if (! Schema::hasTable('product_variants')) {
            return;
        }

        if ($this->hasIndex('product_variants', 'product_variants_product_color_size_unique')) {
            Schema::table('product_variants', function (Blueprint $table): void {
                $table->dropUnique('product_variants_product_color_size_unique');
            });
        }

        if (Schema::hasColumn('product_variants', 'deleted_at')) {
            Schema::table('product_variants', function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $database = DB::getDatabaseName();

            return DB::table('information_schema.STATISTICS')
                ->where('TABLE_SCHEMA', $database)
                ->where('TABLE_NAME', $table)
                ->where('INDEX_NAME', $indexName)
                ->exists();
        }

        return Schema::hasIndex($table, $indexName);
    }

    private function hasForeignKey(string $table, string $foreignKeyName): bool
    {
        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $database = DB::getDatabaseName();

            return DB::table('information_schema.TABLE_CONSTRAINTS')
                ->where('TABLE_SCHEMA', $database)
                ->where('TABLE_NAME', $table)
                ->where('CONSTRAINT_NAME', $foreignKeyName)
                ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
                ->exists();
        }

        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            if (($foreignKey['name'] ?? null) === $foreignKeyName) {
                return true;
            }
        }

        return false;
    }
};
