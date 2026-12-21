// Dữ liệu mẫu tĩnh cho giao diện Shop & Admin (chưa kết nối API/database thật).
// Tên bảng và tên cột khớp 100% với docs/quanly_phukien.sql (Aura Accessories)
// để sang Buổi 2–6 thay bằng API Laravel mà không phải sửa tên trường trong giao diện.

// ---- Hằng trạng thái khớp giá trị lưu trong database ----
export const ORDER_STATUS = {
  pending: "Chờ xác nhận",
  confirmed: "Đã xác nhận",
  shipping: "Đang giao",
  delivered: "Đã giao",
  completed: "Hoàn tất",
  cancelled: "Đã hủy",
};

export const PAYMENT_STATUS = {
  pending: "Chờ thanh toán",
  unpaid: "Chưa thanh toán",
  paid: "Đã thanh toán",
  refunded: "Đã hoàn tiền",
  failed: "Thất bại",
};

export const PAYMENT_METHODS = {
  cod: "Thanh toán khi nhận hàng (COD)",
  vnpay: "VNPay",
  momo: "Ví MoMo",
  bank_transfer: "Chuyển khoản ngân hàng",
};

export const CONTACT_STATUS = {
  pending: "Chưa xử lý",
  replied: "Đã phản hồi",
};

export const STOCK_TYPE = {
  import: "Phiếu nhập",
  export: "Phiếu xuất",
};

// ---- Bảng `categories` ----
export const categories = [
  { id: 1, parent_id: null, name: "Giày dép", slug: "giay-dep", image: null, description: "Giày sneaker, cao gót, loafer và sandal thời trang.", sort_order: 1, is_featured: 1, status: 1, created_at: "2026-11-01T08:00:00", updated_at: "2026-11-01T08:00:00", deleted_at: null },
  { id: 2, parent_id: 1, name: "Giày Sneaker", slug: "giay-sneaker", image: null, description: "Sneaker năng động chính hãng Nike, Adidas.", sort_order: 1, is_featured: 1, status: 1, created_at: "2026-11-01T08:05:00", updated_at: "2026-11-01T08:05:00", deleted_at: null },
  { id: 3, parent_id: 1, name: "Giày công sở", slug: "giay-cong-so", image: null, description: "Giày cao gót nữ và loafer nam thanh lịch.", sort_order: 2, is_featured: 0, status: 1, created_at: "2026-11-01T08:10:00", updated_at: "2026-11-01T08:10:00", deleted_at: null },
  { id: 4, parent_id: null, name: "Túi xách", slug: "tui-xach", image: null, description: "Túi đeo chéo, túi tote và ví cầm tay.", sort_order: 2, is_featured: 1, status: 1, created_at: "2026-11-01T08:15:00", updated_at: "2026-11-01T08:15:00", deleted_at: null },
  { id: 5, parent_id: null, name: "Trang sức", slug: "trang-suc", image: null, description: "Nhẫn, vòng tay, dây chuyền bạc 925 tinh xảo.", sort_order: 3, is_featured: 1, status: 1, created_at: "2026-11-01T08:20:00", updated_at: "2026-11-01T08:20:00", deleted_at: null },
  { id: 6, parent_id: null, name: "Phụ kiện khác", slug: "phu-kien-khac", image: null, description: "Kính mát, thắt lưng và hộp quà tặng.", sort_order: 4, is_featured: 0, status: 0, created_at: "2026-11-01T08:25:00", updated_at: "2026-11-01T08:25:00", deleted_at: null },
];

// ---- Bảng `brands` ----
export const brands = [
  { id: 1, name: "Nike", slug: "nike", logo: null, origin: "Mỹ", description: "Thương hiệu giày thể thao và thời trang hàng đầu thế giới.", sort_order: 1, status: 1, created_at: "2026-11-01T08:00:00", updated_at: "2026-11-01T08:00:00", deleted_at: null },
  { id: 2, name: "Adidas", slug: "adidas", logo: null, origin: "Đức", description: "Giày sneaker cổ điển và hiệu năng cao.", sort_order: 2, status: 1, created_at: "2026-11-01T08:05:00", updated_at: "2026-11-01T08:05:00", deleted_at: null },
  { id: 3, name: "Charles & Keith", slug: "charles-keith", logo: null, origin: "Singapore", description: "Túi xách và giày dép nữ hiện đại, thanh lịch.", sort_order: 3, status: 1, created_at: "2026-11-01T08:10:00", updated_at: "2026-11-01T08:10:00", deleted_at: null },
  { id: 4, name: "Pedro", slug: "pedro", logo: null, origin: "Singapore", description: "Giày da và túi đeo chéo phong cách tối giản.", sort_order: 4, status: 1, created_at: "2026-11-01T08:15:00", updated_at: "2026-11-01T08:15:00", deleted_at: null },
  { id: 5, name: "PNJ", slug: "pnj", logo: null, origin: "Việt Nam", description: "Trang sức bạc 925 và đá quý chính hãng.", sort_order: 5, status: 1, created_at: "2026-11-01T08:20:00", updated_at: "2026-11-01T08:20:00", deleted_at: null },
  { id: 6, name: "Pandora", slug: "pandora", logo: null, origin: "Đan Mạch", description: "Vòng tay charm thủ công tinh tế.", sort_order: 6, status: 0, created_at: "2026-11-01T08:25:00", updated_at: "2026-11-01T08:25:00", deleted_at: null },
];

// ---- Bảng `products` (16 sản phẩm Aura Accessories — thumbnail null để tránh 404 khi chưa có ảnh thật) ----
export const products = [
  { id: 1, category_id: 2, brand_id: 1, name: "Giày Nike Air Force 1 '07", slug: "giay-nike-air-force-1-07", sku: "NIKE-AF1-07", material: "Da tổng hợp", gender: "unisex", price: 2950000, sale_price: 2650000, stock: 24, sold_count: 18, thumbnail: null, description: "Biểu tượng sneaker trắng cổ điển, đế Air êm ái dễ phối đồ.", is_featured: 1, status: 1, created_at: "2026-11-02T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 2, category_id: 2, brand_id: 2, name: "Giày Adidas Samba OG", slug: "giay-adidas-samba-og", sku: "ADI-SAMBA-OG", material: "Da lộn & Da trơn", gender: "unisex", price: 2700000, sale_price: null, stock: 16, sold_count: 14, thumbnail: null, description: "Thiết kế retro vượt thời gian với mũi chữ T đặc trưng.", is_featured: 1, status: 1, created_at: "2026-11-03T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 3, category_id: 3, brand_id: 3, name: "Giày cao gót mũi nhọn Charles & Keith", slug: "giay-cao-got-mui-nhon-ck", sku: "CK-HEEL-01", material: "Da PU cao cấp", gender: "female", price: 1390000, sale_price: 1190000, stock: 25, sold_count: 9, thumbnail: null, description: "Gót nhọn 7cm tôn dáng, phù hợp công sở và dự tiệc.", is_featured: 1, status: 1, created_at: "2026-11-04T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 4, category_id: 3, brand_id: 4, name: "Giày Loafer Da Bò Pedro", slug: "giay-loafer-da-bo-pedro", sku: "PEDRO-LOAFER-01", material: "Da bò thật", gender: "male", price: 2490000, sale_price: null, stock: 20, sold_count: 7, thumbnail: null, description: "Phom dáng tinh gọn, lót da mềm thoáng khí cả ngày.", is_featured: 0, status: 1, created_at: "2026-11-05T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 5, category_id: 4, brand_id: 3, name: "Túi xách Charles & Keith Gabine", slug: "tui-xach-charles-keith-gabine", sku: "CK-GABINE-01", material: "Da nhân tạo", gender: "female", price: 1890000, sale_price: 1690000, stock: 19, sold_count: 22, thumbnail: null, description: "Khóa chữ U mạ vàng nổi bật, kèm 2 dây đeo linh hoạt.", is_featured: 1, status: 1, created_at: "2026-11-06T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 6, category_id: 4, brand_id: 4, name: "Túi đeo chéo Pedro Icon", slug: "tui-deo-cheo-pedro-icon", sku: "PEDRO-BAG-01", material: "Da sần", gender: "unisex", price: 1590000, sale_price: null, stock: 12, sold_count: 6, thumbnail: null, description: "Ngăn chứa gọn gàng, chống trầy xước tốt.", is_featured: 0, status: 1, created_at: "2026-11-07T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 7, category_id: 4, brand_id: 3, name: "Túi Tote công sở Charles & Keith", slug: "tui-tote-cong-so-ck", sku: "CK-TOTE-01", material: "Da PU mềm", gender: "female", price: 2150000, sale_price: 1890000, stock: 0, sold_count: 11, thumbnail: null, description: "Đựng vừa laptop 14 inch, thích hợp đi làm và đi học.", is_featured: 0, status: 1, created_at: "2026-11-08T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 8, category_id: 5, brand_id: 5, name: "Nhẫn bạc 925 PNJ Đính Đá", slug: "nhan-bac-925-pnj-dinh-da", sku: "PNJ-RING-925", material: "Bạc 925 & Đá CZ", gender: "female", price: 750000, sale_price: 680000, stock: 40, sold_count: 25, thumbnail: null, description: "Thiết kế thanh mảnh, đính đá CZ sáng lấp lánh.", is_featured: 1, status: 1, created_at: "2026-11-09T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 9, category_id: 5, brand_id: 6, name: "Vòng tay charm Pandora Moments", slug: "vong-tay-charm-pandora-moments", sku: "PANDORA-BRACE-01", material: "Bạc Sterling 925", gender: "female", price: 2450000, sale_price: 2190000, stock: 14, sold_count: 15, thumbnail: null, description: "Khóa trái tim đặc trưng, dễ dàng kết hợp nhiều hạt charm.", is_featured: 1, status: 1, created_at: "2026-11-10T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 10, category_id: 5, brand_id: 5, name: "Dây chuyền bạc PNJ Cỏ 4 Lá", slug: "day-chuyen-bac-pnj-co-4-la", sku: "PNJ-NECK-01", material: "Bạc 925", gender: "female", price: 890000, sale_price: null, stock: 22, sold_count: 10, thumbnail: null, description: "Biểu tượng may mắn, phù hợp làm quà tặng ý nghĩa.", is_featured: 0, status: 1, created_at: "2026-11-11T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 11, category_id: 2, brand_id: 2, name: "Giày Adidas Stan Smith Classic", slug: "giay-adidas-stan-smith-classic", sku: "ADI-STAN-01", material: "Da tái chế", gender: "unisex", price: 2550000, sale_price: 2290000, stock: 18, sold_count: 8, thumbnail: null, description: "Phong cách tối giản với gót xanh lá kinh điển.", is_featured: 0, status: 1, created_at: "2026-11-12T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 12, category_id: 4, brand_id: 4, name: "Ví cầm tay Pedro Da Mịn", slug: "vi-cam-tay-pedro-da-min", sku: "PEDRO-WALLET-01", material: "Da bò mịn", gender: "male", price: 950000, sale_price: null, stock: 30, sold_count: 13, thumbnail: null, description: "Nhiều ngăn đựng thẻ tiện lợi, hộp quà sang trọng.", is_featured: 0, status: 1, created_at: "2026-11-13T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 13, category_id: 2, brand_id: 1, name: "Giày Nike Dunk Low Panda", slug: "giay-nike-dunk-low-panda", sku: "NIKE-DUNK-PANDA", material: "Da trơn", gender: "unisex", price: 3200000, sale_price: 2890000, stock: 30, sold_count: 12, thumbnail: null, description: "Phối màu đen trắng quốc dân, đệm cổ chân êm.", is_featured: 1, status: 1, created_at: "2026-11-14T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 14, category_id: 5, brand_id: 5, name: "Bông tai bạc PNJ Ngọc Trai", slug: "bong-tai-bac-pnj-ngoc-trai", sku: "PNJ-EAR-01", material: "Bạc 925 & Ngọc trai", gender: "female", price: 1150000, sale_price: 990000, stock: 17, sold_count: 5, thumbnail: null, description: "Vẻ đẹp dịu dàng với ngọc trai nước ngọt tự nhiên.", is_featured: 0, status: 1, created_at: "2026-11-15T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 15, category_id: 3, brand_id: 3, name: "Giày Mary Jane Charles & Keith", slug: "giay-mary-jane-ck", sku: "CK-MJ-01", material: "Da bóng", gender: "female", price: 1490000, sale_price: null, stock: 9, sold_count: 4, thumbnail: null, description: "Quai ngang cổ điển, dễ phối với chân váy và đầm dài.", is_featured: 0, status: 1, created_at: "2026-11-16T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 16, category_id: 6, brand_id: 4, name: "Thắt lưng da Pedro Khóa Bạc", slug: "that-lung-da-pedro-khoa-bac", sku: "PEDRO-BELT-01", material: "Da bò thật", gender: "male", price: 1290000, sale_price: 1090000, stock: 0, sold_count: 2, thumbnail: null, description: "Mặt khóa hợp kim chống gỉ, bản dây 3.2cm.", is_featured: 0, status: 0, created_at: "2026-11-17T09:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
];

// ---- Bảng `product_images` ----
export const productImages = [
  { id: 1, product_id: 1, image_url: "products/nike-af1.jpg", alt_text: "Giày Nike Air Force 1 '07", is_primary: 1, sort_order: 1, created_at: "2026-11-02T09:00:00", updated_at: "2026-11-02T09:00:00" },
  { id: 2, product_id: 3, image_url: "products/ck-heels.jpg", alt_text: "Giày cao gót mũi nhọn Charles & Keith", is_primary: 1, sort_order: 1, created_at: "2026-11-04T09:00:00", updated_at: "2026-11-04T09:00:00" },
  { id: 3, product_id: 4, image_url: "products/pedro-loafer.jpg", alt_text: "Giày Loafer Da Bò Pedro", is_primary: 1, sort_order: 1, created_at: "2026-11-05T09:00:00", updated_at: "2026-11-05T09:00:00" },
  { id: 4, product_id: 5, image_url: "products/ck-gabine.jpg", alt_text: "Túi xách Charles & Keith Gabine", is_primary: 1, sort_order: 1, created_at: "2026-11-06T09:00:00", updated_at: "2026-11-06T09:00:00" },
  { id: 5, product_id: 8, image_url: "products/pnj-ring.jpg", alt_text: "Nhẫn bạc 925 PNJ Đính Đá", is_primary: 1, sort_order: 1, created_at: "2026-11-09T09:00:00", updated_at: "2026-11-09T09:00:00" },
  { id: 6, product_id: 13, image_url: "products/nike-dunk-panda.jpg", alt_text: "Giày Nike Dunk Low Panda", is_primary: 1, sort_order: 1, created_at: "2026-11-14T09:00:00", updated_at: "2026-11-14T09:00:00" },
];

// ---- Bảng `product_variants` ----
export const productVariants = [
  { id: 1, product_id: 3, color: "Đen", size: "36", sku: "CK-HEEL-BLK-36", price: 1390000, sale_price: 1190000, stock: 12, image_url: null, status: 1, created_at: "2026-11-04T09:10:00", updated_at: "2026-11-04T09:10:00", deleted_at: null },
  { id: 2, product_id: 3, color: "Kem", size: "37", sku: "CK-HEEL-CRM-37", price: 1390000, sale_price: 1190000, stock: 13, image_url: null, status: 1, created_at: "2026-11-04T09:10:00", updated_at: "2026-11-04T09:10:00", deleted_at: null },
  { id: 3, product_id: 4, color: "Đen", size: "41", sku: "PEDRO-LOAF-BLK-41", price: 2490000, sale_price: null, stock: 10, image_url: null, status: 1, created_at: "2026-11-05T09:10:00", updated_at: "2026-11-05T09:10:00", deleted_at: null },
  { id: 4, product_id: 4, color: "Nâu Bò", size: "42", sku: "PEDRO-LOAF-BRN-42", price: 2490000, sale_price: null, stock: 10, image_url: null, status: 1, created_at: "2026-11-05T09:10:00", updated_at: "2026-11-05T09:10:00", deleted_at: null },
  { id: 5, product_id: 13, color: "Trắng Đen", size: "39", sku: "NIKE-DUNK-39", price: 3200000, sale_price: 2890000, stock: 14, image_url: null, status: 1, created_at: "2026-11-14T09:10:00", updated_at: "2026-11-14T09:10:00", deleted_at: null },
  { id: 6, product_id: 13, color: "Trắng Đen", size: "41", sku: "NIKE-DUNK-41", price: 3200000, sale_price: 2890000, stock: 16, image_url: null, status: 1, created_at: "2026-11-14T09:10:00", updated_at: "2026-11-14T09:10:00", deleted_at: null },
];

// ---- Bảng `users` (không chứa password / remember_token ở frontend) ----
export const users = [
  { id: 1, name: "Quản trị viên Aura", email: "admin@aura.vn", email_verified_at: "2026-11-01T08:00:00", phone: "0901000001", address: "123 Lê Lợi, Phường Bến Thành, Quận 1, TP.HCM", role: "admin", status: 1, created_at: "2026-11-01T08:00:00", updated_at: "2026-11-01T08:00:00" },
  { id: 2, name: "Nguyễn Văn An", email: "an.nguyen@gmail.com", email_verified_at: "2026-11-02T08:00:00", phone: "0909123456", address: "123 Nguyễn Huệ, Quận 1, TP.HCM", role: "customer", status: 1, created_at: "2026-11-02T08:00:00", updated_at: "2026-11-02T08:00:00" },
  { id: 3, name: "Trần Thị Bình", email: "binh.tran@gmail.com", email_verified_at: "2026-11-05T10:30:00", phone: "0912345678", address: "88 Pasteur, Quận 3, TP.HCM", role: "customer", status: 1, created_at: "2026-11-05T10:30:00", updated_at: "2026-11-05T10:30:00" },
  { id: 4, name: "Lê Minh Châu", email: "chau.le@gmail.com", email_verified_at: null, phone: "0923456789", address: "45 Hai Bà Trưng, Quận 1, TP.HCM", role: "customer", status: 0, created_at: "2026-11-12T14:15:00", updated_at: "2026-11-20T09:00:00" },
  { id: 5, name: "Phạm Quốc Dũng", email: "dung.pham@gmail.com", email_verified_at: "2026-11-18T09:45:00", phone: "0934567890", address: "12 Quang Trung, Gò Vấp, TP.HCM", role: "customer", status: 1, created_at: "2026-11-18T09:45:00", updated_at: "2026-11-18T09:45:00" },
  { id: 6, name: "Võ Thu Hà", email: "ha.vo@gmail.com", email_verified_at: "2026-11-25T16:20:00", phone: "0945678901", address: "77 Điện Biên Phủ, Bình Thạnh, TP.HCM", role: "customer", status: 1, created_at: "2026-11-25T16:20:00", updated_at: "2026-11-25T16:20:00" },
  { id: 7, name: "Đặng Gia Huy", email: "huy.dang@gmail.com", email_verified_at: "2026-12-01T11:05:00", phone: "0956789012", address: "210 Nguyễn Văn Cừ, Quận 5, TP.HCM", role: "customer", status: 1, created_at: "2026-12-01T11:05:00", updated_at: "2026-12-01T11:05:00" },
];

// ---- Bảng `user_addresses` ----
export const userAddresses = [
  { id: 1, user_id: 2, receiver_name: "Nguyễn Văn An", receiver_phone: "0909123456", province: "TP. Hồ Chí Minh", district: "Quận 1", ward: "Phường Bến Nghé", address_detail: "123 Nguyễn Huệ", is_default: 1, created_at: "2026-11-02T08:10:00", updated_at: "2026-11-02T08:10:00" },
  { id: 2, user_id: 2, receiver_name: "Nguyễn Văn An", receiver_phone: "0909123456", province: "Hà Nội", district: "Quận Thanh Xuân", ward: "Phường Thượng Đình", address_detail: "45 Nguyễn Trãi", is_default: 0, created_at: "2026-11-02T08:15:00", updated_at: "2026-11-02T08:15:00" },
  { id: 3, user_id: 3, receiver_name: "Trần Thị Bình", receiver_phone: "0912345678", province: "TP. Hồ Chí Minh", district: "Quận 3", ward: "Phường Võ Thị Sáu", address_detail: "88 Pasteur", is_default: 1, created_at: "2026-11-05T10:35:00", updated_at: "2026-11-05T10:35:00" },
];

// ---- Bảng `vouchers` ----
export const vouchers = [
  { id: 1, code: "WELCOME10", name: "Ưu đãi thành viên mới 10%", description: "Giảm 10% tối đa 200.000đ cho đơn hàng từ 500.000đ.", discount_type: "percent", discount_value: 10, max_discount: 200000, min_order_value: 500000, usage_limit: 100, per_user_limit: 1, used_count: 1, start_date: "2026-11-01 00:00:00", end_date: "2027-12-31 23:59:59", is_active: 1, created_at: "2026-11-01T08:00:00", updated_at: "2026-12-14T10:00:00", deleted_at: null },
  { id: 2, code: "AURA150K", name: "Giảm thẳng 150.000đ", description: "Áp dụng cho hóa đơn từ 1.500.000đ trên toàn hệ thống.", discount_type: "fixed", discount_value: 150000, max_discount: 150000, min_order_value: 1500000, usage_limit: 50, per_user_limit: 1, used_count: 1, start_date: "2026-11-15 00:00:00", end_date: "2027-12-31 23:59:59", is_active: 1, created_at: "2026-11-15T08:00:00", updated_at: "2026-12-10T10:00:00", deleted_at: null },
  { id: 3, code: "FREESHIP30", name: "Hỗ trợ phí vận chuyển 30.000đ", description: "Áp dụng cho đơn từ 300.000đ.", discount_type: "fixed", discount_value: 30000, max_discount: 30000, min_order_value: 300000, usage_limit: 200, per_user_limit: 2, used_count: 0, start_date: "2026-12-01 00:00:00", end_date: "2027-06-30 23:59:59", is_active: 1, created_at: "2026-12-01T08:00:00", updated_at: "2026-12-01T08:00:00", deleted_at: null },
  { id: 4, code: "EXPIRED2025", name: "Khuyến mãi cuối năm 2025", description: "Chương trình đã kết thúc.", discount_type: "percent", discount_value: 20, max_discount: 300000, min_order_value: 1000000, usage_limit: 200, per_user_limit: 1, used_count: 45, start_date: "2025-12-01 00:00:00", end_date: "2025-12-31 23:59:59", is_active: 0, created_at: "2025-11-25T08:00:00", updated_at: "2026-01-01T00:00:00", deleted_at: null },
];

// ---- Bảng `carts` & `cart_items` ----
export const carts = [
  { id: 1, user_id: 2, session_token: null, voucher_id: 1, created_at: "2026-12-15T08:00:00", updated_at: "2026-12-15T09:10:00" },
];

export const cartItems = [
  { id: 1, cart_id: 1, product_id: 1, product_variant_id: null, variant_key: 0, quantity: 1, is_selected: 1, created_at: "2026-12-15T08:05:00", updated_at: "2026-12-15T08:05:00" },
  { id: 2, cart_id: 1, product_id: 13, product_variant_id: 5, variant_key: 5, quantity: 2, is_selected: 1, created_at: "2026-12-15T09:10:00", updated_at: "2026-12-15T09:10:00" },
];

// ---- Bảng `orders` (đủ 6 trạng thái order_status) ----
export const orders = [
  {
    id: 1, user_id: 2, voucher_id: null, voucher_code: null, order_code: "ORD20261215001",
    receiver_name: "Nguyễn Văn An", receiver_phone: "0909123456", receiver_email: "an.nguyen@gmail.com",
    shipping_address: "123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP.HCM",
    subtotal: 4340000, shipping_fee: 30000, discount_amount: 0, total_amount: 4370000,
    payment_method: "cod", payment_status: "unpaid", order_status: "pending",
    shipping_provider: null, tracking_code: null, note: "Giao trong giờ hành chính.",
    cancel_reason: null, cancelled_by: null, cancelled_at: null,
    paid_at: null, shipped_at: null, delivered_at: null, completed_at: null,
    created_at: "2026-12-15T09:15:00", updated_at: "2026-12-15T09:15:00",
  },
  {
    id: 2, user_id: 3, voucher_id: null, voucher_code: null, order_code: "ORD20261214002",
    receiver_name: "Trần Thị Bình", receiver_phone: "0912345678", receiver_email: "binh.tran@gmail.com",
    shipping_address: "88 Pasteur, Phường Võ Thị Sáu, Quận 3, TP.HCM",
    subtotal: 2490000, shipping_fee: 0, discount_amount: 0, total_amount: 2490000,
    payment_method: "bank_transfer", payment_status: "paid", order_status: "confirmed",
    shipping_provider: null, tracking_code: null, note: "Kiểm tra kỹ hộp giày giúp mình.",
    cancel_reason: null, cancelled_by: null, cancelled_at: null,
    paid_at: "2026-12-14T11:20:00", shipped_at: null, delivered_at: null, completed_at: null,
    created_at: "2026-12-14T11:00:00", updated_at: "2026-12-14T13:00:00",
  },
  {
    id: 3, user_id: 2, voucher_id: 1, voucher_code: "WELCOME10", order_code: "ORD20261214003",
    receiver_name: "Nguyễn Văn An", receiver_phone: "0909123456", receiver_email: "an.nguyen@gmail.com",
    shipping_address: "45 Nguyễn Trãi, Phường Thượng Đình, Quận Thanh Xuân, Hà Nội",
    subtotal: 2890000, shipping_fee: 0, discount_amount: 200000, total_amount: 2690000,
    payment_method: "vnpay", payment_status: "paid", order_status: "shipping",
    shipping_provider: "GHN", tracking_code: "GHN889911", note: "Gọi trước khi giao hàng.",
    cancel_reason: null, cancelled_by: null, cancelled_at: null,
    paid_at: "2026-12-14T14:05:00", shipped_at: "2026-12-14T18:00:00", delivered_at: null, completed_at: null,
    created_at: "2026-12-14T14:00:00", updated_at: "2026-12-14T18:00:00",
  },
  {
    id: 4, user_id: 5, voucher_id: null, voucher_code: null, order_code: "ORD20261213004",
    receiver_name: "Phạm Quốc Dũng", receiver_phone: "0934567890", receiver_email: "dung.pham@gmail.com",
    shipping_address: "12 Quang Trung, Gò Vấp, TP.HCM",
    subtotal: 1590000, shipping_fee: 30000, discount_amount: 0, total_amount: 1620000,
    payment_method: "momo", payment_status: "paid", order_status: "delivered",
    shipping_provider: "GHTK", tracking_code: "GHTK223344", note: null,
    cancel_reason: null, cancelled_by: null, cancelled_at: null,
    paid_at: "2026-12-13T09:10:00", shipped_at: "2026-12-13T15:00:00", delivered_at: "2026-12-14T10:30:00", completed_at: null,
    created_at: "2026-12-13T09:00:00", updated_at: "2026-12-14T10:30:00",
  },
  {
    id: 5, user_id: 2, voucher_id: 2, voucher_code: "AURA150K", order_code: "ORD20261210005",
    receiver_name: "Nguyễn Văn An", receiver_phone: "0909123456", receiver_email: "an.nguyen@gmail.com",
    shipping_address: "123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP.HCM",
    subtotal: 3550000, shipping_fee: 0, discount_amount: 150000, total_amount: 3400000,
    payment_method: "vnpay", payment_status: "paid", order_status: "completed",
    shipping_provider: "GHTK", tracking_code: "GHTK556677", note: "Gói quà giúp mình nhé.",
    cancel_reason: null, cancelled_by: null, cancelled_at: null,
    paid_at: "2026-12-10T08:10:00", shipped_at: "2026-12-11T09:00:00", delivered_at: "2026-12-12T15:00:00", completed_at: "2026-12-13T10:00:00",
    created_at: "2026-12-10T08:00:00", updated_at: "2026-12-13T10:00:00",
  },
  {
    id: 6, user_id: 4, voucher_id: null, voucher_code: null, order_code: "ORD20261212006",
    receiver_name: "Lê Minh Châu", receiver_phone: "0923456789", receiver_email: "chau.le@gmail.com",
    shipping_address: "45 Hai Bà Trưng, Quận 1, TP.HCM",
    subtotal: 1190000, shipping_fee: 30000, discount_amount: 0, total_amount: 1220000,
    payment_method: "cod", payment_status: "unpaid", order_status: "cancelled",
    shipping_provider: null, tracking_code: null, note: "Hủy trước khi đóng gói.",
    cancel_reason: "Khách đổi ý chọn mẫu khác", cancelled_by: 4, cancelled_at: "2026-12-12T16:25:00",
    paid_at: null, shipped_at: null, delivered_at: null, completed_at: null,
    created_at: "2026-12-12T15:00:00", updated_at: "2026-12-12T16:25:00",
  },
];

// ---- Bảng `order_items` ----
export const orderItems = [
  { id: 1, order_id: 1, product_id: 1, product_variant_id: null, product_name: "Giày Nike Air Force 1 '07", product_thumbnail: null, variant_sku: "NIKE-AF1-07", variant_label: null, quantity: 1, original_price: 2950000, unit_price: 2650000, line_total: 2650000, created_at: "2026-12-15T09:15:00", updated_at: "2026-12-15T09:15:00" },
  { id: 2, order_id: 1, product_id: 5, product_variant_id: null, product_name: "Túi xách Charles & Keith Gabine", product_thumbnail: null, variant_sku: "CK-GABINE-01", variant_label: null, quantity: 1, original_price: 1890000, unit_price: 1690000, line_total: 1690000, created_at: "2026-12-15T09:15:00", updated_at: "2026-12-15T09:15:00" },
  { id: 3, order_id: 2, product_id: 4, product_variant_id: 3, product_name: "Giày Loafer Da Bò Pedro", product_thumbnail: null, variant_sku: "PEDRO-LOAF-BLK-41", variant_label: "Đen - 41", quantity: 1, original_price: 2490000, unit_price: 2490000, line_total: 2490000, created_at: "2026-12-14T11:00:00", updated_at: "2026-12-14T11:00:00" },
  { id: 4, order_id: 3, product_id: 13, product_variant_id: 5, product_name: "Giày Nike Dunk Low Panda", product_thumbnail: null, variant_sku: "NIKE-DUNK-39", variant_label: "Trắng Đen - 39", quantity: 1, original_price: 3200000, unit_price: 2890000, line_total: 2890000, created_at: "2026-12-14T14:00:00", updated_at: "2026-12-14T14:00:00" },
  { id: 5, order_id: 4, product_id: 6, product_variant_id: null, product_name: "Túi đeo chéo Pedro Icon", product_thumbnail: null, variant_sku: "PEDRO-BAG-01", variant_label: null, quantity: 1, original_price: 1590000, unit_price: 1590000, line_total: 1590000, created_at: "2026-12-13T09:00:00", updated_at: "2026-12-13T09:00:00" },
  { id: 6, order_id: 5, product_id: 8, product_variant_id: null, product_name: "Nhẫn bạc 925 PNJ Đính Đá", product_thumbnail: null, variant_sku: "PNJ-RING-925", variant_label: null, quantity: 2, original_price: 750000, unit_price: 680000, line_total: 1360000, created_at: "2026-12-10T08:00:00", updated_at: "2026-12-10T08:00:00" },
  { id: 7, order_id: 5, product_id: 9, product_variant_id: null, product_name: "Vòng tay charm Pandora Moments", product_thumbnail: null, variant_sku: "PANDORA-BRACE-01", variant_label: null, quantity: 1, original_price: 2450000, unit_price: 2190000, line_total: 2190000, created_at: "2026-12-10T08:00:00", updated_at: "2026-12-10T08:00:00" },
  { id: 8, order_id: 6, product_id: 3, product_variant_id: 1, product_name: "Giày cao gót mũi nhọn Charles & Keith", product_thumbnail: null, variant_sku: "CK-HEEL-BLK-36", variant_label: "Đen - 36", quantity: 1, original_price: 1390000, unit_price: 1190000, line_total: 1190000, created_at: "2026-12-12T15:00:00", updated_at: "2026-12-12T15:00:00" },
];

// ---- Bảng `order_status_histories` ----
export const orderStatusHistories = [
  { id: 1, order_id: 1, user_id: 2, from_status: null, status: "pending", actor_role: "customer", note: "Khách hàng đặt đơn hàng mới.", created_at: "2026-12-15T09:15:00" },
  { id: 2, order_id: 3, user_id: 2, from_status: null, status: "pending", actor_role: "customer", note: "Khách hàng đặt đơn hàng mới.", created_at: "2026-12-14T14:00:00" },
  { id: 3, order_id: 3, user_id: 1, from_status: "pending", status: "confirmed", actor_role: "admin", note: "Admin xác nhận đơn hàng.", created_at: "2026-12-14T15:00:00" },
  { id: 4, order_id: 3, user_id: 1, from_status: "confirmed", status: "shipping", actor_role: "admin", note: "Đã bàn giao cho GHN (GHN889911).", created_at: "2026-12-14T18:00:00" },
  { id: 5, order_id: 5, user_id: 2, from_status: null, status: "pending", actor_role: "customer", note: "Khách hàng đặt đơn hàng mới.", created_at: "2026-12-10T08:00:00" },
  { id: 6, order_id: 5, user_id: 1, from_status: "pending", status: "confirmed", actor_role: "admin", note: "Admin xác nhận đơn hàng.", created_at: "2026-12-10T09:30:00" },
  { id: 7, order_id: 5, user_id: 1, from_status: "confirmed", status: "shipping", actor_role: "admin", note: "Đã bàn giao GHTK (GHTK556677).", created_at: "2026-12-11T09:00:00" },
  { id: 8, order_id: 5, user_id: 1, from_status: "shipping", status: "delivered", actor_role: "admin", note: "Đơn hàng đã giao thành công.", created_at: "2026-12-12T15:00:00" },
  { id: 9, order_id: 5, user_id: 2, from_status: "delivered", status: "completed", actor_role: "customer", note: "Khách xác nhận đã nhận hàng.", created_at: "2026-12-13T10:00:00" },
  { id: 10, order_id: 6, user_id: 4, from_status: "pending", status: "cancelled", actor_role: "customer", note: "Khách đổi ý chọn mẫu khác", created_at: "2026-12-12T16:25:00" },
];

// ---- Bảng `payments` ----
export const payments = [
  { id: 1, order_id: 1, provider: "cod", transaction_code: null, amount: 4370000, status: "pending", payload: null, paid_at: null, created_at: "2026-12-15T09:15:00", updated_at: "2026-12-15T09:15:00" },
  { id: 2, order_id: 2, provider: "bank_transfer", transaction_code: "BT20261214002", amount: 2490000, status: "paid", payload: "{\"bank\":\"Vietcombank\",\"code\":\"BT20261214002\"}", paid_at: "2026-12-14T11:20:00", created_at: "2026-12-14T11:00:00", updated_at: "2026-12-14T11:20:00" },
  { id: 3, order_id: 3, provider: "vnpay", transaction_code: "VNP20261214003", amount: 2690000, status: "paid", payload: "{\"gateway\":\"vnpay\",\"code\":\"VNP20261214003\"}", paid_at: "2026-12-14T14:05:00", created_at: "2026-12-14T14:00:00", updated_at: "2026-12-14T14:05:00" },
  { id: 4, order_id: 4, provider: "momo", transaction_code: "MOMO20261213004", amount: 1620000, status: "paid", payload: "{\"gateway\":\"momo\",\"code\":\"MOMO20261213004\"}", paid_at: "2026-12-13T09:10:00", created_at: "2026-12-13T09:00:00", updated_at: "2026-12-13T09:10:00" },
  { id: 5, order_id: 5, provider: "vnpay", transaction_code: "VNP20261210005", amount: 3400000, status: "paid", payload: "{\"gateway\":\"vnpay\",\"code\":\"VNP20261210005\"}", paid_at: "2026-12-10T08:10:00", created_at: "2026-12-10T08:00:00", updated_at: "2026-12-10T08:10:00" },
  { id: 6, order_id: 6, provider: "cod", transaction_code: null, amount: 1220000, status: "failed", payload: null, paid_at: null, created_at: "2026-12-12T15:00:00", updated_at: "2026-12-12T16:25:00" },
];

// ---- Bảng `voucher_usages` ----
export const voucherUsages = [
  { id: 1, voucher_id: 1, user_id: 2, order_id: 3, discount_amount: 200000, used_at: "2026-12-14T14:00:00" },
  { id: 2, voucher_id: 2, user_id: 2, order_id: 5, discount_amount: 150000, used_at: "2026-12-10T08:00:00" },
];

// ---- Bảng `reviews` ----
export const reviews = [
  { id: 1, user_id: 2, product_id: 8, order_id: 5, order_item_id: 6, rating: 5, comment: "Nhẫn bạc sáng đẹp, đúng size, đóng gói rất cẩn thận!", images: null, status: 1, created_at: "2026-12-13T12:00:00", updated_at: "2026-12-13T12:00:00" },
  { id: 2, user_id: 2, product_id: 9, order_id: 5, order_item_id: 7, rating: 5, comment: "Hộp quà sang trọng, giao hàng nhanh.", images: null, status: 1, created_at: "2026-12-13T12:05:00", updated_at: "2026-12-13T12:05:00" },
  { id: 3, user_id: 5, product_id: 6, order_id: 4, order_item_id: 5, rating: 4, comment: "Túi đẹp, da mềm, vừa vặn khi đi chơi cuối tuần.", images: null, status: 1, created_at: "2026-12-14T15:00:00", updated_at: "2026-12-14T15:00:00" },
];

// ---- Bảng `wishlists` ----
export const wishlists = [
  { id: 1, user_id: 2, product_id: 1, created_at: "2026-12-11T08:00:00" },
  { id: 2, user_id: 2, product_id: 5, created_at: "2026-12-11T08:05:00" },
  { id: 3, user_id: 2, product_id: 13, created_at: "2026-12-11T08:10:00" },
];

// ---- Bảng `topics` ----
export const topics = [
  { id: 1, name: "Xu hướng thời trang", slug: "xu-huong-thoi-trang", description: "Cập nhật xu hướng phối giày, túi xách và phụ kiện mới nhất.", status: 1, created_at: "2026-11-01T08:00:00", updated_at: "2026-11-01T08:00:00" },
  { id: 2, name: "Mẹo bảo quản phụ kiện", slug: "meo-bao-quan-phu-kien", description: "Hướng dẫn vệ sinh giày da, túi xách và trang sức bạc 925.", status: 1, created_at: "2026-11-01T08:05:00", updated_at: "2026-11-01T08:05:00" },
  { id: 3, name: "Khuyến mãi & Sự kiện", slug: "khuyen-mai-su-kien", description: "Thông tin các chương trình ưu đãi tại Aura Accessories.", status: 1, created_at: "2026-11-01T08:10:00", updated_at: "2026-11-01T08:10:00" },
];

// ---- Bảng `posts` ----
export const posts = [
  { id: 1, topic_id: 1, user_id: 1, title: "5 Cách Phối Sneaker Trắng Năng Động", slug: "5-cach-phoi-sneaker-trang", excerpt: "Sneaker trắng luôn dễ phối trong mọi dịp.", content: "<p>Kết hợp sneaker trắng với quần jeans hoặc blazer để tạo vẻ ngoài thanh lịch mà vẫn trẻ trung...</p>", thumbnail: null, views: 320, status: 1, published_at: "2026-11-20T08:00:00", created_at: "2026-11-19T08:00:00", updated_at: "2026-12-01T08:00:00" },
  { id: 2, topic_id: 2, user_id: 1, title: "Bí Quyết Bảo Quản Trang Sức Bạc 925", slug: "bi-quyet-bao-quan-bac-925", excerpt: "Giữ trang sức bạc luôn sáng bóng như mới.", content: "<p>Lau nhẹ bằng khăn mềm và bảo quản nơi khô ráo, tránh tiếp xúc trực tiếp với hóa chất...</p>", thumbnail: null, views: 215, status: 1, published_at: "2026-11-25T09:00:00", created_at: "2026-11-24T09:00:00", updated_at: "2026-12-02T09:00:00" },
  { id: 3, topic_id: 3, user_id: 1, title: "Ưu Đãi Cuối Năm: Mã WELCOME10 Giảm 10%", slug: "uu-dai-cuoi-nam-welcome10", excerpt: "Nhập mã WELCOME10 cho đơn từ 500.000đ.", content: "<p>Giảm ngay 10% tối đa 200.000đ cho đơn đầu tiên tại hệ thống Aura Accessories...</p>", thumbnail: null, views: 180, status: 1, published_at: "2026-12-01T10:00:00", created_at: "2026-11-30T10:00:00", updated_at: "2026-12-01T10:00:00" },
  { id: 4, topic_id: 1, user_id: 1, title: "Xu hướng túi xách công sở đầu năm 2027", slug: "xu-huong-tui-xach-2027", excerpt: "Điểm qua những phom dáng túi được yêu thích nhất.", content: "<p>Bài viết đang được biên tập...</p>", thumbnail: null, views: 0, status: 0, published_at: null, created_at: "2026-12-15T08:00:00", updated_at: "2026-12-15T08:00:00" },
];

// ---- Bảng `pages` ----
export const pages = [
  { id: 1, title: "Giới thiệu về Aura Accessories", slug: "gioi-thieu", content: "<p>Aura Accessories chuyên cung cấp giày dép, túi xách và trang sức chính hãng.</p>", status: 1, created_at: "2026-11-01T08:00:00", updated_at: "2026-11-01T08:00:00" },
  { id: 2, title: "Chính sách đổi trả & bảo hành", slug: "chinh-sach-doi-tra", content: "<p>Hỗ trợ đổi size hoặc hoàn tiền trong vòng 7 ngày kể từ ngày nhận hàng.</p>", status: 1, created_at: "2026-11-01T08:05:00", updated_at: "2026-11-01T08:05:00" },
  { id: 3, title: "Hướng dẫn mua hàng & thanh toán", slug: "huong-dan-mua-hang", content: "<p>Hỗ trợ thanh toán COD, chuyển khoản ngân hàng, VNPay và ví MoMo.</p>", status: 1, created_at: "2026-11-01T08:10:00", updated_at: "2026-11-01T08:10:00" },
];

// ---- Bảng `menus` ----
export const menus = [
  { id: 1, parent_id: null, name: "Trang chủ", url: "/", position: "header", sort_order: 1, is_active: 1, created_at: "2026-11-01T08:00:00", updated_at: "2026-11-01T08:00:00" },
  { id: 2, parent_id: null, name: "Sản phẩm", url: "/products", position: "header", sort_order: 2, is_active: 1, created_at: "2026-11-01T08:00:00", updated_at: "2026-11-01T08:00:00" },
  { id: 3, parent_id: null, name: "Bài viết", url: "/posts", position: "header", sort_order: 3, is_active: 1, created_at: "2026-11-01T08:00:00", updated_at: "2026-11-01T08:00:00" },
  { id: 4, parent_id: null, name: "Liên hệ", url: "/contact", position: "header", sort_order: 4, is_active: 1, created_at: "2026-11-01T08:00:00", updated_at: "2026-11-01T08:00:00" },
  { id: 5, parent_id: null, name: "Giới thiệu", url: "/pages/gioi-thieu", position: "footer", sort_order: 1, is_active: 1, created_at: "2026-11-01T08:00:00", updated_at: "2026-11-01T08:00:00" },
  { id: 6, parent_id: null, name: "Chính sách đổi trả", url: "/pages/chinh-sach-doi-tra", position: "footer", sort_order: 2, is_active: 1, created_at: "2026-11-01T08:00:00", updated_at: "2026-11-01T08:00:00" },
  { id: 7, parent_id: null, name: "Hướng dẫn mua hàng", url: "/pages/huong-dan-mua-hang", position: "footer", sort_order: 3, is_active: 1, created_at: "2026-11-01T08:00:00", updated_at: "2026-11-01T08:00:00" },
];

// ---- Bảng `banners` ----
export const banners = [
  { id: 1, title: "Bộ Sưu Tập Sneaker 2026", subtitle: "Nike & Adidas chính hãng - Giảm đến 15%", image_url: "banners/banner-sneaker-2026.jpg", link_url: "/products?category=giay-sneaker", position: "home_slider", sort_order: 1, is_active: 1, created_at: "2026-11-01T08:00:00", updated_at: "2026-11-01T08:00:00" },
  { id: 2, title: "Túi Xách Công Sở Thanh Lịch", subtitle: "Charles & Keith & Pedro New Arrivals", image_url: "banners/banner-tuixach.jpg", link_url: "/products?category=tui-xach", position: "home_slider", sort_order: 2, is_active: 1, created_at: "2026-11-01T08:05:00", updated_at: "2026-11-01T08:05:00" },
  { id: 3, title: "Trang Sức Bạc 925 Tinh Xảo", subtitle: "Quà tặng ý nghĩa từ PNJ & Pandora", image_url: "banners/banner-trangsuc.jpg", link_url: "/products?category=trang-suc", position: "home_promo", sort_order: 1, is_active: 1, created_at: "2026-11-01T08:10:00", updated_at: "2026-11-01T08:10:00" },
];

// ---- Bảng `contacts` ----
export const contacts = [
  { id: 1, name: "Hoàng Thị Lan", email: "lan.hoang@gmail.com", phone: "0944556677", subject: "Tư vấn chọn size giày Nike AF1", message: "Chân 38.5 nên chọn size 39 phải không ạ?", reply_content: null, replied_by: null, status: "pending", replied_at: null, created_at: "2026-12-14T10:00:00", updated_at: "2026-12-14T10:00:00" },
  { id: 2, name: "Vũ Quốc Đạt", email: "dat.vu@gmail.com", phone: "0977889900", subject: "Hỏi về gói quà Pandora", message: "Shop có hỗ trợ hộp quà kèm thiệp viết tay không?", reply_content: "Dạ có hỗ trợ miễn phí hộp quà chính hãng và thiệp ạ.", replied_by: 1, status: "replied", replied_at: "2026-12-13T16:00:00", created_at: "2026-12-13T14:20:00", updated_at: "2026-12-13T16:00:00" },
  { id: 3, name: "Ngô Minh Thư", email: "thu.ngo@gmail.com", phone: null, subject: "Kiểm tra bảo hành túi Charles & Keith", message: "Túi mua tháng trước bị bung đường chỉ thì đổi thế nào ạ?", reply_content: null, replied_by: null, status: "pending", replied_at: null, created_at: "2026-12-15T08:45:00", updated_at: "2026-12-15T08:45:00" },
];

// ---- Bảng `settings` ----
export const settings = {
  id: 1,
  site_name: "Aura Accessories",
  logo: null,
  favicon: null,
  email: "cskh@aura.vn",
  phone: "1900 6868",
  address: "123 Lê Lợi, Phường Bến Thành, Quận 1, TP.HCM",
  facebook_url: "https://facebook.com/aura.accessories",
  instagram_url: "https://instagram.com/aura.accessories",
  youtube_url: "https://youtube.com/@auraaccessories",
  meta_title: "Aura Accessories - Giày dép, Túi xách & Trang sức chính hãng",
  meta_description: "Hệ thống bán lẻ giày sneaker, túi xách thời trang và trang sức bạc 925 chính hãng.",
  created_at: "2026-11-01T08:00:00",
  updated_at: "2026-11-01T08:00:00",
};

// ---- Bảng `stock_transactions` & `stock_transaction_items` ----
export const stockTransactions = [
  { id: 1, user_id: 1, order_id: null, code: "PN20261201001", type: "import", supplier_name: "Nhà phân phối Nike Việt Nam", reason: "Nhập hàng định kỳ tháng 12", note: "Kiểm đủ tem nhãn chính hãng.", total_amount: 36000000, created_at: "2026-12-01T09:00:00", updated_at: "2026-12-01T09:00:00" },
  { id: 2, user_id: 1, order_id: 3, code: "PX20261214001", type: "export", supplier_name: null, reason: "Xuất kho theo đơn hàng ORD20261214003", note: "Giao qua GHN", total_amount: 2890000, created_at: "2026-12-14T18:00:00", updated_at: "2026-12-14T18:00:00" },
  { id: 3, user_id: 1, order_id: null, code: "PN20261216002", type: "import", supplier_name: "Charles & Keith Việt Nam", reason: "Bổ sung mẫu bán chạy cuối năm", note: "Lô hàng gồm túi Gabine.", total_amount: 11000000, created_at: "2026-12-16T08:30:00", updated_at: "2026-12-16T08:30:00" },
];

export const stockTransactionItems = [
  { id: 1, stock_transaction_id: 1, product_id: 1, product_variant_id: null, quantity: 20, unit_price: 1800000, line_total: 36000000, created_at: "2026-12-01T09:00:00", updated_at: "2026-12-01T09:00:00" },
  { id: 2, stock_transaction_id: 2, product_id: 13, product_variant_id: 5, quantity: 1, unit_price: 2890000, line_total: 2890000, created_at: "2026-12-14T18:00:00", updated_at: "2026-12-14T18:00:00" },
  { id: 3, stock_transaction_id: 3, product_id: 5, product_variant_id: null, quantity: 10, unit_price: 1100000, line_total: 11000000, created_at: "2026-12-16T08:30:00", updated_at: "2026-12-16T08:30:00" },
];

// ---- Các hàm truy vấn dữ liệu mẫu ----
export function getProductBySlug(slug) {
  return products.find((p) => p.slug === slug && p.status === 1 && !p.deleted_at);
}

export function getProductById(id) {
  return products.find((p) => p.id === Number(id));
}

export function getProductVariants(productId) {
  return productVariants.filter((v) => v.product_id === Number(productId) && !v.deleted_at);
}

export function getProductImages(productId) {
  return productImages
    .filter((img) => img.product_id === Number(productId))
    .sort((a, b) => a.sort_order - b.sort_order);
}

export function getProductReviews(productId) {
  return reviews.filter((r) => r.product_id === Number(productId) && r.status === 1);
}

export function getCategoryName(id) {
  return categories.find((c) => c.id === Number(id))?.name ?? "—";
}

export function getBrandName(id) {
  return brands.find((b) => b.id === Number(id))?.name ?? "—";
}

export function getTopicName(id) {
  return topics.find((t) => t.id === Number(id))?.name ?? "—";
}

export function getUserById(id) {
  return users.find((u) => u.id === Number(id));
}

export function getUserAddresses(userId) {
  return userAddresses.filter((a) => a.user_id === Number(userId));
}

// Ghép giỏ hàng với sản phẩm & biến thể để hiển thị giá thực bán
export function getCartLines(cartId = 1) {
  return cartItems
    .filter((item) => item.cart_id === Number(cartId))
    .map((item) => {
      const product = getProductById(item.product_id);
      const variant = item.product_variant_id
        ? productVariants.find((v) => v.id === item.product_variant_id) ?? null
        : null;
      const unit_price = variant?.sale_price ?? variant?.price ?? product?.sale_price ?? product?.price ?? 0;
      return {
        ...item,
        product,
        variant,
        unit_price,
        line_total: unit_price * item.quantity,
      };
    });
}

export function getOrderItems(orderId) {
  return orderItems.filter((i) => i.order_id === Number(orderId));
}

export function getOrderHistories(orderId) {
  return orderStatusHistories.filter((h) => h.order_id === Number(orderId));
}

export function getOrderPayment(orderId) {
  return payments.find((p) => p.order_id === Number(orderId)) ?? null;
}

export function getStockTransactionItems(transactionId) {
  return stockTransactionItems.filter((i) => i.stock_transaction_id === Number(transactionId));
}
