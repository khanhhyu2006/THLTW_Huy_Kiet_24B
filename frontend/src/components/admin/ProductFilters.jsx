"use client";

import { useEffect, useState } from "react";
import { catalogService } from "@/services/apiService";
import { flattenCategories } from "@/lib/category";

// Hai ô chọn Danh mục & Nhãn hàng đặt bên trong SearchForm (form GET)
export default function ProductFilters({ categoryId = "", brandId = "" }) {
  const [categories, setCategories] = useState([]);
  const [brands, setBrands] = useState([]);

  useEffect(() => {
    let ignore = false;
    Promise.all([catalogService.getCategories(), catalogService.getBrands()])
      .then(([catRes, brandRes]) => {
        if (ignore) return;
        setCategories(flattenCategories(catRes.data.data ?? []));
        setBrands(brandRes.data.data ?? []);
      })
      .catch(() => {});

    return () => {
      ignore = true;
    };
  }, []);

  return (
    <>
      <select
        key={`cat-${categoryId}-${categories.length}`}
        name="category_id"
        defaultValue={categoryId}
        className="input max-w-44"
      >
        <option value="">Tất cả danh mục</option>
        {categories.map((c) => (
          <option key={c.id} value={String(c.id)}>
            {c.label}
          </option>
        ))}
      </select>

      <select
        key={`brand-${brandId}-${brands.length}`}
        name="brand_id"
        defaultValue={brandId}
        className="input max-w-44"
      >
        <option value="">Tất cả nhãn hàng</option>
        {brands.map((b) => (
          <option key={b.id} value={String(b.id)}>
            {b.name}
          </option>
        ))}
      </select>
    </>
  );
}
