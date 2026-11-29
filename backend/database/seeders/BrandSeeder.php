<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    // Tạo 15 thương hiệu công khai và 1 thương hiệu ẩn để kiểm tra phân trang và bộ lọc.
    public function run(): void
    {
        $brands = [
            ['slug' => 'samsung', 'name' => 'Samsung', 'sort_order' => 20, 'status' => 1],
            ['slug' => 'anker', 'name' => 'Anker', 'sort_order' => 10, 'status' => 1],
            ['slug' => 'apple', 'name' => 'Apple', 'sort_order' => 30, 'status' => 1],
            ['slug' => 'baseus', 'name' => 'Baseus', 'sort_order' => 40, 'status' => 1],
            ['slug' => 'ugreen', 'name' => 'Ugreen', 'sort_order' => 50, 'status' => 1],
            ['slug' => 'xiaomi', 'name' => 'Xiaomi', 'sort_order' => 60, 'status' => 1],
            ['slug' => 'sony', 'name' => 'Sony', 'sort_order' => 70, 'status' => 1],
            ['slug' => 'jbl', 'name' => 'JBL', 'sort_order' => 80, 'status' => 1],
            ['slug' => 'logitech', 'name' => 'Logitech', 'sort_order' => 90, 'status' => 1],
            ['slug' => 'belkin', 'name' => 'Belkin', 'sort_order' => 100, 'status' => 1],
            ['slug' => 'spigen', 'name' => 'Spigen', 'sort_order' => 110, 'status' => 1],
            ['slug' => 'aukey', 'name' => 'Aukey', 'sort_order' => 120, 'status' => 1],
            ['slug' => 'ravpower', 'name' => 'RavPower', 'sort_order' => 130, 'status' => 1],
            ['slug' => 'remax', 'name' => 'Remax', 'sort_order' => 140, 'status' => 1],
            ['slug' => 'hoco', 'name' => 'Hoco', 'sort_order' => 150, 'status' => 1],
            ['slug' => 'thuong-hieu-an', 'name' => 'Thương hiệu ẩn', 'sort_order' => 0, 'status' => 0],
        ];

        foreach ($brands as $brand) {
            Brand::firstOrCreate(
                ['slug' => $brand['slug']],
                [
                    'name' => $brand['name'],
                    'sort_order' => $brand['sort_order'],
                    'status' => $brand['status'],
                ]
            );
        }
    }
}
