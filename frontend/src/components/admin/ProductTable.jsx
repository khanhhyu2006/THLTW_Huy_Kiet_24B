"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { productService } from "@/services/apiService";
import { getErrorMessage } from "@/lib/axios";
import { formatPrice } from "@/lib/format";
import Alert from "@/components/ui/Alert";
import Pagination from "@/components/ui/Pagination";
import StatusBadge from "./StatusBadge";
import Table from "./Table";
import ProductThumbCell from "./ProductThumbCell";

const PER_PAGE = 5;

// q, categoryId, brandId, page: lấy từ URL ở page.jsx rồi truyền vào
export default function ProductTable({
  q,
  categoryId = "",
  brandId = "",
  page,
}) {
  const router = useRouter();
  const [result, setResult] = useState(null); // { data: [...], meta: {...} }
  const [error, setError] = useState("");
  const [notice, setNotice] = useState("");
  const [reloadKey, setReloadKey] = useState(0); // tăng lên 1 => tải lại danh sách

  const filterQuery = {};
  if (q) filterQuery.q = q;
  if (categoryId) filterQuery.category_id = categoryId;
  if (brandId) filterQuery.brand_id = brandId;

  // Gọi API mỗi khi q, categoryId, brandId, page hoặc reloadKey thay đổi
  useEffect(() => {
    let ignore = false; // bỏ qua kết quả cũ nếu người dùng đã chuyển trang khác
    productService
      .getAll({
        keyword: q || undefined,
        category_id: categoryId || undefined,
        brand_id: brandId || undefined,
        page,
        per_page: PER_PAGE,
      })
      .then((res) => {
        if (!ignore) {
          setResult(res.data); // Laravel trả { data, links, meta }
          setError("");
        }
      })
      .catch((err) => {
        if (!ignore) setError(getErrorMessage(err));
      });

    return () => {
      ignore = true;
    };
  }, [q, categoryId, brandId, page, reloadKey]);

  async function handleDelete(product) {
    // Tạm dùng xóa vĩnh viễn luôn (khi nào bật Thùng rác thì mở lại dòng remove bên dưới)
    if (!window.confirm(`Xóa VĨNH VIỄN "${product.name}"? Không thể hoàn tác!`)) {
      return;
    }
    try {
      // const res = await productService.remove(product.id);
      const res = await productService.forceDelete(product.id);
      setNotice(res.data.message);
      setError("");
      const { current_page } = result.meta;
      if (result.data.length === 1 && current_page > 1) {
        // Vừa xóa dòng cuối cùng của trang -> lùi về trang trước
        const params = new URLSearchParams(filterQuery);
        params.set("page", current_page - 1);
        router.push(`/admin/products?${params}`);
      } else {
        setReloadKey((k) => k + 1);
      }
    } catch (err) {
      setError(getErrorMessage(err));
    }
  }

  if (error && !result) return <Alert type="error">{error}</Alert>;
  if (!result) {
    return (
      <p className="py-6 text-center text-gray-500">Đang tải dữ liệu...</p>
    );
  }

  const { data: products, meta } = result;

  return (
    <div>
      <Alert type="error">{error}</Alert>
      <Alert>{notice}</Alert>

      <Table
        headers={[
          "ID",
          "Ảnh",
          "SKU",
          "Tên sản phẩm",
          "Danh mục",
          "Nhãn hàng",
          "Giá bán",
          "Tồn",
          "Trạng thái",
          "Thao tác",
        ]}
      >
        {products.length === 0 && (
          <tr>
            <td colSpan={10} className="text-center text-gray-500">
              Không có sản phẩm nào.
            </td>
          </tr>
        )}
        {products.map((p, index) => (
          <tr key={p.id}>
            <td>{(meta.current_page - 1) * (meta.per_page ?? PER_PAGE) + index + 1}</td>
            <td>
              <ProductThumbCell product={p} />
            </td>
            <td>{p.sku ?? "—"}</td>
            <td className="font-medium">{p.name}</td>
            <td>{p.category?.name ?? "—"}</td>
            <td>{p.brand?.name ?? "—"}</td>
            <td>{formatPrice(p.final_price ?? p.sale_price ?? p.price)}</td>
            <td>{p.stock ?? p.quantity ?? 0}</td>
            <td>
              <StatusBadge status={p.status} />
            </td>
            <td className="space-x-3 whitespace-nowrap">
              <Link
                href={`/admin/products/${p.id}`}
                className="text-gray-700 hover:text-brand"
              >
                Chi tiết
              </Link>
              <Link
                href={`/admin/products/${p.id}/edit`}
                className="text-brand"
              >
                Sửa
              </Link>
              <button
                onClick={() => handleDelete(p)}
                className="text-accent"
              >
                Xóa
              </button>
            </td>
          </tr>
        ))}
      </Table>

      <p className="mt-3 text-sm text-gray-500">
        Tổng: {meta.total} sản phẩm
      </p>
      <Pagination
        meta={meta}
        basePath="/admin/products"
        query={filterQuery}
      />
    </div>
  );
}
