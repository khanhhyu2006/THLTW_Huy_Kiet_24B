"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { productService } from "@/services/apiService";
import { getErrorMessage } from "@/lib/axios";
import { formatDate, formatPrice } from "@/lib/format";
import Alert from "@/components/ui/Alert";
import StatusBadge from "./StatusBadge";

export default function ProductDetail({ productId }) {
  const [product, setProduct] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");

  useEffect(() => {
    let ignore = false;
    productService
      .getById(productId)
      .then((res) => {
        if (!ignore) {
          setProduct(res.data.data);
          setError("");
        }
      })
      .catch((err) => {
        if (!ignore) setError(getErrorMessage(err));
      })
      .finally(() => {
        if (!ignore) setLoading(false);
      });

    return () => {
      ignore = true;
    };
  }, [productId]);

  if (loading) {
    return (
      <p className="py-6 text-center text-gray-500">Đang tải dữ liệu...</p>
    );
  }

  if (error || !product) {
    return (
      <div>
        <Alert type="error">{error || "Không tìm thấy sản phẩm."}</Alert>
        <Link href="/admin/products" className="btn-outline">
          Quay lại
        </Link>
      </div>
    );
  }

  const p = product;
  const hasSale = p.sale_price !== null && p.sale_price !== undefined;

  return (
    <div className="space-y-6 rounded-lg border bg-white p-6">
      <div className="grid gap-6 md:grid-cols-[240px_1fr]">
        <div>
          {p.thumbnail_url ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img
              src={p.thumbnail_url}
              alt={p.name}
              className="aspect-square w-full rounded-lg border object-cover"
            />
          ) : (
            <div className="flex aspect-square w-full items-center justify-center rounded-lg border bg-gray-100 p-4 text-center text-sm text-gray-400">
              {p.name}
            </div>
          )}
        </div>

        <div className="space-y-3 text-sm">
          <div className="flex flex-wrap items-center gap-2">
            <h2 className="text-xl font-bold">{p.name}</h2>
            <StatusBadge status={p.status} />
            {Boolean(p.is_featured) && (
              <span className="rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-medium text-yellow-700">
                Nổi bật
              </span>
            )}
          </div>

          <p className="text-gray-500">
            ID: <b>#{p.id}</b> · SKU: <b>{p.sku ?? "—"}</b> · Slug:{" "}
            <b>{p.slug}</b>
          </p>

          <div className="flex items-baseline gap-3">
            <span className="text-xl font-bold text-accent">
              {formatPrice(p.final_price ?? p.sale_price ?? p.price)}
            </span>
            {hasSale && (
              <span className="text-gray-400 line-through">
                {formatPrice(p.price)}
              </span>
            )}
          </div>

          <div className="grid gap-2 pt-2 sm:grid-cols-2">
            <p>
              <span className="text-gray-500">Danh mục:</span>{" "}
              <b>{p.category?.name ?? "—"}</b>
            </p>
            <p>
              <span className="text-gray-500">Nhãn hàng:</span>{" "}
              <b>{p.brand?.name ?? "—"}</b>
            </p>
            <p>
              <span className="text-gray-500">Số lượng tồn:</span>{" "}
              <b>{p.stock ?? p.quantity ?? 0}</b>
            </p>
            <p>
              <span className="text-gray-500">Chất liệu:</span>{" "}
              <b>{p.material ?? "—"}</b>
            </p>
            <p>
              <span className="text-gray-500">Giới tính:</span>{" "}
              <b>{p.gender ?? "—"}</b>
            </p>
            <p>
              <span className="text-gray-500">Cập nhật:</span>{" "}
              <b>{p.updated_at ? formatDate(p.updated_at) : "—"}</b>
            </p>
          </div>
        </div>
      </div>

      <div className="border-t pt-4">
        <p className="mb-1 text-sm font-semibold">Mô tả sản phẩm</p>
        <p className="whitespace-pre-line text-sm text-gray-700">
          {p.description || "Chưa có mô tả."}
        </p>
      </div>

      <div className="flex gap-2 border-t pt-4">
        <Link href={`/admin/products/${p.id}/edit`} className="btn">
          Sửa sản phẩm
        </Link>
        <Link href="/admin/products" className="btn-outline">
          Quay lại
        </Link>
      </div>
    </div>
  );
}
