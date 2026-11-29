# Hướng dẫn kiểm thử API bằng Postman Collection

File collection: `backend/postman/THLTW_Backend_API.postman_collection.json`

## 1. Danh sách 9 API đã ghép (Người 1 + Người 2)

| Nhóm | Phụ trách | Method | Endpoint | Mô tả |
| --- | --- | --- | --- | --- |
| Categories | Người 1 | `GET` | `/api/categories` | Danh sách danh mục công khai phân trang (`paginate(12)`) |
| Categories | Người 1 | `GET` | `/api/categories/{slug}` | Chi tiết danh mục công khai theo `slug` (404 nếu ẩn/không tồn tại) |
| Categories | Người 1 | `GET` | `/api/categories/id/{id}` | Chi tiết danh mục công khai theo `id` (chỉ nhận số, 404 nếu ẩn/không tồn tại) |
| Brands | Người 2 | `GET` | `/api/brands` | Danh sách thương hiệu công khai phân trang (`paginate(12)`, hỗ trợ `?page=` và `?per_page=`) |
| Brands | Người 2 | `GET` | `/api/brands/{slug}` | Chi tiết thương hiệu công khai theo `slug` (404 nếu ẩn/không tồn tại) |
| Brands | Người 2 | `GET` | `/api/brands/id/{id}` | Chi tiết thương hiệu công khai theo `id` (chỉ nhận số, 404 nếu ẩn/không tồn tại) |
| Products | Người 2 | `GET` | `/api/products` | Danh sách sản phẩm công khai phân trang (`paginate(12)`, mới nhất trước, hỗ trợ `?page=` và `?per_page=`) |
| Products | Người 1 | `GET` | `/api/products/{slug}` | Chi tiết sản phẩm công khai theo `slug` (404 nếu ẩn/xóa mềm/không tồn tại) |
| Products | Người 1 | `GET` | `/api/products/id/{id}` | Chi tiết sản phẩm công khai theo `id` (chỉ nhận số, 404 nếu ẩn/xóa mềm/không tồn tại) |

## 2. Cách chạy kiểm thử với Postman

1. Trong thư mục `backend/`, khởi động server Laravel:
   ```bash
   php artisan serve
   ```
   (Nếu dùng CSDL mẫu mới thay vì `quanly_phukien`, chạy trước `php artisan migrate` và `php artisan db:seed --class=ApiPracticeSeeder`.)
2. Mở **Postman** → **Import** → chọn file `backend/postman/THLTW_Backend_API.postman_collection.json`.
3. Kiểm tra biến `base_url` trong tab **Variables** của Collection (mặc định `http://127.0.0.1:8000`).
4. Chọn **Run collection** để chạy toàn bộ 26 request kiểm thử:
   - Các request danh sách (`GET /api/categories`, `GET /api/brands`, `GET /api/products`) sẽ tự động lưu `id` và `slug` hợp lệ đầu tiên vào biến collection (`category_id`, `category_slug`, `brand_id`, `brand_slug`, `product_id`, `product_slug`) nên hoạt động trơn tru trên cả CSDL `quanly_phukien` lẫn dữ liệu seed mẫu.
   - Đã bao gồm các kịch bản kiểm tra phân trang (`page=2`, `per_page=5`), lọc bản ghi ẩn (`status = 0` trả 404), bản ghi không tồn tại (404) và ID không phải số (`id/abc` trả 404).

## 3. Chạy kiểm thử tự động PHPUnit

Trong thư mục `backend/`:

```bash
php artisan test
```
