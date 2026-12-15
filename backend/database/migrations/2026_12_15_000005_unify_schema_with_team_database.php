<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Đồng bộ và thống nhất schema 35 bảng (thêm bảng Queue, cột/index tối ưu và chuẩn hóa độ dài cột).
    public function up(): void
    {
        $this->createQueueTables();
        $this->upgradeBanners();
        $this->upgradeBrands();
        $this->upgradeCategories();
        $this->upgradeContacts();
        $this->upgradeMenus();
        $this->upgradePosts();
        $this->upgradeProducts();
        $this->upgradeProductImages();
        $this->upgradeProductVariants();
        $this->upgradeSettings();
        $this->upgradeStockTransactions();
        $this->upgradeStockTransactionItems();
        $this->upgradeUsers();
        $this->upgradeVouchers();
        $this->widenColumnLengths();
    }

    // Hoàn tác các cột, chỉ mục, khóa ngoại và bảng đã bổ sung trong bản hợp nhất.
    public function down(): void
    {
        $this->downgradeVouchers();
        $this->downgradeUsers();
        $this->downgradeStockTransactionItems();
        $this->downgradeStockTransactions();
        $this->downgradeSettings();
        $this->downgradeProductVariants();
        $this->downgradeProductImages();
        $this->downgradeProducts();
        $this->downgradePosts();
        $this->downgradeMenus();
        $this->downgradeContacts();
        $this->downgradeCategories();
        $this->downgradeBrands();
        $this->downgradeBanners();
        $this->dropQueueTables();
    }

    private function createQueueTables(): void
    {
        if (! Schema::hasTable('jobs')) {
            Schema::create('jobs', function (Blueprint $table): void {
                $table->id();
                $table->string('queue')->index();
                $table->longText('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });
        }

        if (! Schema::hasTable('job_batches')) {
            Schema::create('job_batches', function (Blueprint $table): void {
                $table->string('id')->primary();
                $table->string('name');
                $table->integer('total_jobs');
                $table->integer('pending_jobs');
                $table->integer('failed_jobs');
                $table->longText('failed_job_ids');
                $table->mediumText('options')->nullable();
                $table->integer('cancelled_at')->nullable();
                $table->integer('created_at');
                $table->integer('finished_at')->nullable();
            });
        }

        if (! Schema::hasTable('failed_jobs')) {
            Schema::create('failed_jobs', function (Blueprint $table): void {
                $table->id();
                $table->string('uuid')->unique();
                $table->text('connection');
                $table->text('queue');
                $table->longText('payload');
                $table->longText('exception');
                $table->timestamp('failed_at')->useCurrent();
            });
        }
    }

    private function dropQueueTables(): void
    {
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('jobs');
    }

    private function upgradeBanners(): void
    {
        if (! Schema::hasTable('banners')) {
            return;
        }

        Schema::table('banners', function (Blueprint $table): void {
            if (! Schema::hasColumn('banners', 'subtitle')) {
                $table->string('subtitle', 255)->nullable()->after('title');
            }
            if (! Schema::hasColumn('banners', 'position')) {
                $table->string('position', 30)->default('home_slider')->after('link_url');
            }
        });

        if (Schema::hasColumn('banners', 'position')
            && Schema::hasColumn('banners', 'is_active')
            && Schema::hasColumn('banners', 'sort_order')
            && ! $this->hasIndex('banners', 'idx_banners_pos_active_sort')) {
            Schema::table('banners', function (Blueprint $table): void {
                $table->index(['position', 'is_active', 'sort_order'], 'idx_banners_pos_active_sort');
            });
        }
    }

    private function downgradeBanners(): void
    {
        if (! Schema::hasTable('banners')) {
            return;
        }

        if ($this->hasIndex('banners', 'idx_banners_pos_active_sort')) {
            Schema::table('banners', function (Blueprint $table): void {
                $table->dropIndex('idx_banners_pos_active_sort');
            });
        }

        $columns = array_values(array_filter(
            ['subtitle', 'position'],
            fn (string $col): bool => Schema::hasColumn('banners', $col)
        ));

        if ($columns !== []) {
            Schema::table('banners', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    private function upgradeBrands(): void
    {
        if (! Schema::hasTable('brands')) {
            return;
        }

        if (! Schema::hasColumn('brands', 'sort_order')) {
            Schema::table('brands', function (Blueprint $table): void {
                $column = $table->unsignedInteger('sort_order')->default(0);
                if (Schema::hasColumn('brands', 'description')) {
                    $column->after('description');
                }
            });
        }

        if (Schema::hasColumn('brands', 'status')
            && Schema::hasColumn('brands', 'sort_order')
            && ! $this->hasIndexOnColumns('brands', ['status', 'sort_order'])
            && ! $this->hasIndex('brands', 'idx_brands_status_sort')) {
            Schema::table('brands', function (Blueprint $table): void {
                $table->index(['status', 'sort_order'], 'idx_brands_status_sort');
            });
        }
    }

    private function downgradeBrands(): void
    {
        if (! Schema::hasTable('brands')) {
            return;
        }

        if ($this->hasIndex('brands', 'idx_brands_status_sort')) {
            Schema::table('brands', function (Blueprint $table): void {
                $table->dropIndex('idx_brands_status_sort');
            });
        }
    }

    private function upgradeCategories(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        if (! Schema::hasColumn('categories', 'sort_order')) {
            Schema::table('categories', function (Blueprint $table): void {
                $column = $table->unsignedInteger('sort_order')->default(0);
                if (Schema::hasColumn('categories', 'description')) {
                    $column->after('description');
                }
            });
        }

        if (Schema::hasColumn('categories', 'parent_id')
            && Schema::hasColumn('categories', 'status')
            && Schema::hasColumn('categories', 'sort_order')
            && ! $this->hasIndexOnColumns('categories', ['parent_id', 'status', 'sort_order'])
            && ! $this->hasIndex('categories', 'idx_categories_parent_status_sort')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->index(['parent_id', 'status', 'sort_order'], 'idx_categories_parent_status_sort');
            });
        }

        if (Schema::hasColumn('categories', 'is_featured')
            && Schema::hasColumn('categories', 'status')
            && ! $this->hasIndex('categories', 'idx_categories_featured_status')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->index(['is_featured', 'status'], 'idx_categories_featured_status');
            });
        }
    }

    private function downgradeCategories(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        foreach (['idx_categories_parent_status_sort', 'idx_categories_featured_status'] as $index) {
            if ($this->hasIndex('categories', $index)) {
                Schema::table('categories', function (Blueprint $table) use ($index): void {
                    $table->dropIndex($index);
                });
            }
        }
    }

    private function upgradeContacts(): void
    {
        if (! Schema::hasTable('contacts')) {
            return;
        }

        if (! Schema::hasColumn('contacts', 'replied_by')) {
            Schema::table('contacts', function (Blueprint $table): void {
                $table->unsignedBigInteger('replied_by')->nullable()->after('reply_content');
            });
        }

        if (Schema::hasColumn('contacts', 'status')
            && Schema::hasColumn('contacts', 'created_at')
            && ! $this->hasIndex('contacts', 'idx_contacts_status_created')) {
            Schema::table('contacts', function (Blueprint $table): void {
                $table->index(['status', 'created_at'], 'idx_contacts_status_created');
            });
        }

        if (Schema::hasColumn('contacts', 'replied_by')
            && ! $this->hasIndex('contacts', 'idx_contacts_replied_by')) {
            Schema::table('contacts', function (Blueprint $table): void {
                $table->index(['replied_by'], 'idx_contacts_replied_by');
            });
        }

        if (Schema::hasTable('users')
            && Schema::hasColumn('contacts', 'replied_by')
            && ! $this->hasForeignKey('contacts', 'fk_contacts_replied_by')) {
            Schema::table('contacts', function (Blueprint $table): void {
                $table->foreign('replied_by', 'fk_contacts_replied_by')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }
    }

    private function downgradeContacts(): void
    {
        if (! Schema::hasTable('contacts')) {
            return;
        }

        if ($this->hasForeignKey('contacts', 'fk_contacts_replied_by')) {
            Schema::table('contacts', function (Blueprint $table): void {
                $table->dropForeign('fk_contacts_replied_by');
            });
        }

        foreach (['idx_contacts_status_created', 'idx_contacts_replied_by'] as $index) {
            if ($this->hasIndex('contacts', $index)) {
                Schema::table('contacts', function (Blueprint $table) use ($index): void {
                    $table->dropIndex($index);
                });
            }
        }

        if (Schema::hasColumn('contacts', 'replied_by')) {
            Schema::table('contacts', function (Blueprint $table): void {
                $table->dropColumn('replied_by');
            });
        }
    }

    private function upgradeMenus(): void
    {
        if (! Schema::hasTable('menus')) {
            return;
        }

        if (Schema::hasColumn('menus', 'position')
            && Schema::hasColumn('menus', 'is_active')
            && Schema::hasColumn('menus', 'sort_order')
            && ! $this->hasIndex('menus', 'idx_menus_pos_active_sort')) {
            Schema::table('menus', function (Blueprint $table): void {
                $table->index(['position', 'is_active', 'sort_order'], 'idx_menus_pos_active_sort');
            });
        }
    }

    private function downgradeMenus(): void
    {
        if (! Schema::hasTable('menus')) {
            return;
        }

        if ($this->hasIndex('menus', 'idx_menus_pos_active_sort')) {
            Schema::table('menus', function (Blueprint $table): void {
                $table->dropIndex('idx_menus_pos_active_sort');
            });
        }
    }

    private function upgradePosts(): void
    {
        if (! Schema::hasTable('posts')) {
            return;
        }

        if (! Schema::hasColumn('posts', 'published_at')) {
            Schema::table('posts', function (Blueprint $table): void {
                $table->timestamp('published_at')->nullable()->after('status');
            });
        }

        if (Schema::hasColumn('posts', 'topic_id')
            && Schema::hasColumn('posts', 'status')
            && Schema::hasColumn('posts', 'published_at')
            && ! $this->hasIndex('posts', 'idx_posts_topic_status_published')) {
            Schema::table('posts', function (Blueprint $table): void {
                $table->index(['topic_id', 'status', 'published_at'], 'idx_posts_topic_status_published');
            });
        }
    }

    private function downgradePosts(): void
    {
        if (! Schema::hasTable('posts')) {
            return;
        }

        if ($this->hasIndex('posts', 'idx_posts_topic_status_published')) {
            Schema::table('posts', function (Blueprint $table): void {
                $table->dropIndex('idx_posts_topic_status_published');
            });
        }

        if (Schema::hasColumn('posts', 'published_at')) {
            Schema::table('posts', function (Blueprint $table): void {
                $table->dropColumn('published_at');
            });
        }
    }

    private function upgradeProducts(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'sku')) {
                $table->string('sku', 50)->nullable()->after('slug');
            }

            if (! Schema::hasColumn('products', 'sold_count')) {
                $sold = $table->unsignedInteger('sold_count')->default(0);
                if (Schema::hasColumn('products', 'stock')) {
                    $sold->after('stock');
                } elseif (Schema::hasColumn('products', 'price')) {
                    $sold->after('price');
                }
            }
        });

        if (Schema::hasColumn('products', 'sku') && ! $this->hasIndex('products', 'products_sku_unique')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->unique(['sku'], 'products_sku_unique');
            });
        }

        if (! $this->hasIndex('products', 'idx_products_category_status')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->index(['category_id', 'status'], 'idx_products_category_status');
            });
        }

        if (! $this->hasIndex('products', 'idx_products_brand_status')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->index(['brand_id', 'status'], 'idx_products_brand_status');
            });
        }

        if (! $this->hasIndex('products', 'idx_products_status_price')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->index(['status', 'price'], 'idx_products_status_price');
            });
        }

        if (Schema::hasColumn('products', 'is_featured')
            && ! $this->hasIndex('products', 'idx_products_featured_status')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->index(['is_featured', 'status'], 'idx_products_featured_status');
            });
        }
    }

    private function downgradeProducts(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        if ($this->hasIndex('products', 'products_sku_unique')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropUnique('products_sku_unique');
            });
        }

        foreach ([
            'idx_products_category_status',
            'idx_products_brand_status',
            'idx_products_status_price',
            'idx_products_featured_status',
        ] as $index) {
            if ($this->hasIndex('products', $index)) {
                Schema::table('products', function (Blueprint $table) use ($index): void {
                    $table->dropIndex($index);
                });
            }
        }

        $columns = array_values(array_filter(
            ['sku', 'sold_count'],
            fn (string $col): bool => Schema::hasColumn('products', $col)
        ));

        if ($columns !== []) {
            Schema::table('products', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    private function upgradeProductImages(): void
    {
        if (! Schema::hasTable('product_images')) {
            return;
        }

        Schema::table('product_images', function (Blueprint $table): void {
            if (! Schema::hasColumn('product_images', 'alt_text')) {
                $table->string('alt_text', 255)->nullable()->after('image_url');
            }
            if (! Schema::hasColumn('product_images', 'is_primary')) {
                $table->boolean('is_primary')->default(false)->after('alt_text');
            }
        });

        if (Schema::hasColumn('product_images', 'product_id')
            && Schema::hasColumn('product_images', 'sort_order')
            && ! $this->hasIndex('product_images', 'idx_product_images_product_sort')) {
            Schema::table('product_images', function (Blueprint $table): void {
                $table->index(['product_id', 'sort_order'], 'idx_product_images_product_sort');
            });
        }
    }

    private function downgradeProductImages(): void
    {
        if (! Schema::hasTable('product_images')) {
            return;
        }

        if ($this->hasIndex('product_images', 'idx_product_images_product_sort')) {
            Schema::table('product_images', function (Blueprint $table): void {
                $table->dropIndex('idx_product_images_product_sort');
            });
        }

        $columns = array_values(array_filter(
            ['alt_text', 'is_primary'],
            fn (string $col): bool => Schema::hasColumn('product_images', $col)
        ));

        if ($columns !== []) {
            Schema::table('product_images', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    private function upgradeProductVariants(): void
    {
        if (! Schema::hasTable('product_variants')) {
            return;
        }

        if (! Schema::hasColumn('product_variants', 'image_url')) {
            Schema::table('product_variants', function (Blueprint $table): void {
                $table->string('image_url', 255)->nullable()->after('stock');
            });
        }
    }

    private function downgradeProductVariants(): void
    {
        if (! Schema::hasTable('product_variants')) {
            return;
        }

        if (Schema::hasColumn('product_variants', 'image_url')) {
            Schema::table('product_variants', function (Blueprint $table): void {
                $table->dropColumn('image_url');
            });
        }
    }

    private function upgradeSettings(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        if (! Schema::hasColumn('settings', 'instagram_url')) {
            Schema::table('settings', function (Blueprint $table): void {
                $table->string('instagram_url', 255)->nullable()->after('facebook_url');
            });
        }
    }

    private function downgradeSettings(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        if (Schema::hasColumn('settings', 'instagram_url')) {
            Schema::table('settings', function (Blueprint $table): void {
                $table->dropColumn('instagram_url');
            });
        }
    }

    private function upgradeStockTransactions(): void
    {
        if (! Schema::hasTable('stock_transactions')) {
            return;
        }

        if (! Schema::hasColumn('stock_transactions', 'supplier_name')) {
            Schema::table('stock_transactions', function (Blueprint $table): void {
                $table->string('supplier_name', 150)->nullable()->after('type');
            });
        }

        if (Schema::hasColumn('stock_transactions', 'type')
            && Schema::hasColumn('stock_transactions', 'created_at')
            && ! $this->hasIndex('stock_transactions', 'idx_stock_transactions_type_created')) {
            Schema::table('stock_transactions', function (Blueprint $table): void {
                $table->index(['type', 'created_at'], 'idx_stock_transactions_type_created');
            });
        }
    }

    private function downgradeStockTransactions(): void
    {
        if (! Schema::hasTable('stock_transactions')) {
            return;
        }

        if ($this->hasIndex('stock_transactions', 'idx_stock_transactions_type_created')) {
            Schema::table('stock_transactions', function (Blueprint $table): void {
                $table->dropIndex('idx_stock_transactions_type_created');
            });
        }

        if (Schema::hasColumn('stock_transactions', 'supplier_name')) {
            Schema::table('stock_transactions', function (Blueprint $table): void {
                $table->dropColumn('supplier_name');
            });
        }
    }

    private function upgradeStockTransactionItems(): void
    {
        if (! Schema::hasTable('stock_transaction_items')) {
            return;
        }

        if (! Schema::hasColumn('stock_transaction_items', 'line_total')) {
            Schema::table('stock_transaction_items', function (Blueprint $table): void {
                $table->decimal('line_total', 12, 2)->default(0)->after('unit_price');
            });
        }
    }

    private function downgradeStockTransactionItems(): void
    {
        if (! Schema::hasTable('stock_transaction_items')) {
            return;
        }

        if (Schema::hasColumn('stock_transaction_items', 'line_total')) {
            Schema::table('stock_transaction_items', function (Blueprint $table): void {
                $table->dropColumn('line_total');
            });
        }
    }

    private function upgradeUsers(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        if (Schema::hasColumn('users', 'role')
            && Schema::hasColumn('users', 'status')
            && ! $this->hasIndex('users', 'idx_users_role_status')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->index(['role', 'status'], 'idx_users_role_status');
            });
        }
    }

    private function downgradeUsers(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        if ($this->hasIndex('users', 'idx_users_role_status')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropIndex('idx_users_role_status');
            });
        }
    }

    private function upgradeVouchers(): void
    {
        if (! Schema::hasTable('vouchers')) {
            return;
        }

        Schema::table('vouchers', function (Blueprint $table): void {
            if (! Schema::hasColumn('vouchers', 'name')) {
                $table->string('name', 150)->nullable()->after('code');
            }
            if (! Schema::hasColumn('vouchers', 'description')) {
                $table->text('description')->nullable()->after('name');
            }
        });

        if (Schema::hasColumn('vouchers', 'is_active')
            && Schema::hasColumn('vouchers', 'start_date')
            && Schema::hasColumn('vouchers', 'end_date')
            && ! $this->hasIndex('vouchers', 'idx_vouchers_active_dates')) {
            Schema::table('vouchers', function (Blueprint $table): void {
                $table->index(['is_active', 'start_date', 'end_date'], 'idx_vouchers_active_dates');
            });
        }
    }

    private function downgradeVouchers(): void
    {
        if (! Schema::hasTable('vouchers')) {
            return;
        }

        if ($this->hasIndex('vouchers', 'idx_vouchers_active_dates')) {
            Schema::table('vouchers', function (Blueprint $table): void {
                $table->dropIndex('idx_vouchers_active_dates');
            });
        }

        $columns = array_values(array_filter(
            ['name', 'description'],
            fn (string $col): bool => Schema::hasColumn('vouchers', $col)
        ));

        if ($columns !== []) {
            Schema::table('vouchers', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    private function widenColumnLengths(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        if (Schema::hasTable('carts') && Schema::hasColumn('carts', 'session_token')) {
            Schema::table('carts', function (Blueprint $table): void {
                $table->string('session_token', 100)->nullable()->change();
            });
        }

        if (Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'variant_label')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->string('variant_label', 120)->nullable()->change();
            });
        }

        if (Schema::hasTable('categories')) {
            Schema::table('categories', function (Blueprint $table): void {
                if (Schema::hasColumn('categories', 'name')) {
                    $table->string('name', 255)->change();
                }
                if (Schema::hasColumn('categories', 'slug')) {
                    $table->string('slug', 255)->change();
                }
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'name')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('name', 255)->change();
            });
        }
    }

    private function hasIndexOnColumns(string $table, array $columns): bool
    {
        foreach (Schema::getIndexes($table) as $index) {
            if (($index['columns'] ?? []) === $columns) {
                return true;
            }
        }

        return false;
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
