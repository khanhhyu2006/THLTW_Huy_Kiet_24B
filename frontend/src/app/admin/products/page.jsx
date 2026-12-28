import Link from "next/link";
import PageHeader from "@/components/admin/PageHeader";
import SearchForm from "@/components/admin/SearchForm";
import ProductFilters from "@/components/admin/ProductFilters";
import ProductTable from "@/components/admin/ProductTable";
import Alert from "@/components/ui/Alert";

export const metadata = { title: "Quản lý sản phẩm" };

// Thông báo sau khi form Thêm/Sửa chuyển về trang này (?success=...)
const MESSAGES = {
  created: "Thêm sản phẩm thành công.",
  updated: "Cập nhật sản phẩm thành công.",
};

export default async function AdminProductsPage({ searchParams }) {
  const {
    q = "",
    category_id = "",
    brand_id = "",
    page = "1",
    success,
  } = await searchParams;
  const hasFilters = Boolean(q || category_id || brand_id);

  return (
    <div>
      <PageHeader
        title="Quản lý sản phẩm"
        actionHref="/admin/products/create"
        actionLabel="+ Thêm sản phẩm"
      />
      <Alert>{MESSAGES[success]}</Alert>

      <div className="flex flex-wrap items-start justify-between gap-4">
        <div className="flex flex-wrap items-center gap-2">
          <SearchForm
            action="/admin/products"
            defaultValue={q}
            placeholder="Tên hoặc SKU..."
          >
            <ProductFilters categoryId={category_id} brandId={brand_id} />
          </SearchForm>
          {hasFilters && (
            <Link href="/admin/products" className="btn-outline mb-4">
              Xóa lọc
            </Link>
          )}
        </div>
        {/* Tạm ẩn nút Thùng rác (chưa dùng tới)
        <Link href="/admin/products/trash" className="btn-outline">
          Thùng rác
        </Link>
        */}
      </div>

      {/* key: đổi điều kiện lọc thì tạo lại bảng, xóa thông báo cũ */}
      <ProductTable
        key={`${q}-${category_id}-${brand_id}`}
        q={q}
        categoryId={category_id}
        brandId={brand_id}
        page={page}
      />
    </div>
  );
}
