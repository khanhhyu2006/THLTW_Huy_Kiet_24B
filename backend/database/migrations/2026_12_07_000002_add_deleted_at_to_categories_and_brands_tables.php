<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Bổ sung cột deleted_at cho bảng categories và brands khi chạy migration mới.
    public function up(): void
    {
        if (! Schema::hasColumn('categories', 'deleted_at')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->softDeletes();
            });
        }

        if (! Schema::hasColumn('brands', 'deleted_at')) {
            Schema::table('brands', function (Blueprint $table): void {
                $table->softDeletes();
            });
        }
    }

    // Gỡ cột deleted_at khi hoàn tác migration này.
    public function down(): void
    {
        if (Schema::hasColumn('brands', 'deleted_at')) {
            Schema::table('brands', function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasColumn('categories', 'deleted_at')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }
    }
};
