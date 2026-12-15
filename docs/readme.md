# Tài liệu Đồng bộ Database `quanly_phukien` (35 bảng)

Schema chuẩn duy nhất của dự án được xuất tại [quanly_phukien.sql](./quanly_phukien.sql) và đồng bộ qua thư mục [backend/database/migrations](../backend/database/migrations).

## 1. Cấu trúc 35 bảng theo 7 phân hệ

| Phân hệ | Số bảng | Danh sách bảng |
|---|---:|---|
| **1. Người dùng & Auth** | 5 | `users`, `user_addresses`, `personal_access_tokens`, `password_reset_tokens`, `sessions` |
| **2. Catalog Sản phẩm** | 7 | `categories`, `brands`, `products`, `product_variants`, `product_images`, `wishlists`, `reviews` |
| **3. Giỏ hàng (Cart)** | 2 | `carts`, `cart_items` |
| **4. Đơn hàng & Thanh toán** | 4 | `orders`, `order_items`, `order_status_histories`, `payments` |
| **5. Khuyến mãi (Voucher)** | 2 | `vouchers`, `voucher_usages` |
| **6. Kho hàng (Inventory)** | 2 | `stock_transactions`, `stock_transaction_items` |
| **7. CMS & Hệ thống** | 13 | `banners`, `menus`, `pages`, `topics`, `posts`, `contacts`, `settings`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations` |

## 2. Quy ước cột thống nhất cho cả nhóm (tránh lệch code)

- **`carts` & `cart_items`**:
  - `carts` có `user_id` (unique), `session_token` (varchar 100, unique) và `voucher_id` (nullable, FK -> `vouchers`).
  - `cart_items` dùng `variant_key` (`product_variant_id ?? 0`) với `UNIQUE(cart_id, product_id, variant_key)` để chống trùng dòng ngay cả khi `product_variant_id IS NULL`.
  - Có `is_selected` (tích chọn thanh toán) và **không lưu cứng `unit_price`** trong `cart_items` (luôn tính động theo giá hiện tại của `product_variants` / `products`).
- **`orders`, `order_items`, `order_status_histories`, `payments`**:
  - `orders` đầy đủ vòng đời & truy vết: `voucher_id`, `voucher_code`, `shipping_provider`, `tracking_code`, `cancel_reason`, `cancelled_by`, `cancelled_at`, `paid_at`, `shipped_at`, `delivered_at`, `completed_at`.
  - `order_items` thống nhất tên cột mã biến thể là **`variant_sku`** (kèm snapshot `product_name`, `product_thumbnail`, `variant_label`, `original_price`, `unit_price`, `line_total`).
  - `order_status_histories` lưu `from_status`, `status`, `actor_role`, `user_id`, `note`.
- **`brands`, `categories`, `products`, `product_variants`, `product_images`**:
  - `brands` và `categories` đều có `sort_order` và `deleted_at`.
  - `products` có `sku` (unique), `sold_count`, `stock`, `sale_price`, `deleted_at` và các composite index lọc theo danh mục, thương hiệu, giá, nổi bật.
  - `product_variants` có `image_url`, `deleted_at` và `UNIQUE(product_id, color, size)`.
  - `product_images` có `alt_text`, `is_primary`, `sort_order`.
- **`vouchers` & `stock_transactions`**:
  - `vouchers` có `name`, `description`, `per_user_limit`, `deleted_at` + index `(is_active, start_date, end_date)`.
  - `stock_transactions` có cả `order_id` (đối soát trừ/hoàn kho theo đơn hàng) và `supplier_name`; `stock_transaction_items` có `line_total`.

## 3. Hướng dẫn đồng bộ giữa các máy thành viên

### Trường hợp A: Máy mới chưa có database `quanly_phukien`
Import trực tiếp file [quanly_phukien.sql](./quanly_phukien.sql) vào MySQL / MariaDB (hoặc phpMyAdmin), sau đó cấu hình `backend/.env` trỏ tới `DB_DATABASE=quanly_phukien`.

### Trường hợp B: Máy đã có sẵn database cũ + dữ liệu đang test
1. Pull code mới nhất về máy.
2. Chạy lệnh sau trong thư mục `backend/` (**tuyệt đối không chạy `migrate:fresh`** để tránh mất bảng/dữ liệu cũ):
   ```bash
   php artisan migrate
   ```
3. Kiểm tra toàn bộ migration đã lên `Ran`:
   ```bash
   php artisan migrate:status
   ```
