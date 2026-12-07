<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Thêm cột deleted_at cho bảng products để hỗ trợ xóa mềm.
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'deleted_at')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->softDeletes();
            });
        }
    }

    // Gỡ cột deleted_at khi hoàn tác migration này.
    public function down(): void
    {
        if (Schema::hasColumn('products', 'deleted_at')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }
    }
};
