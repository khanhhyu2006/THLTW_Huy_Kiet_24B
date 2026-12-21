"use client";
import { brands, categories } from "@/data/mock";

export default function ProductForm({ value = {}, onChange }) {
  const set = (key, next) => onChange({ ...value, [key]: next });
  const fields = [
    ["name", "Tên sản phẩm"],
    ["sku", "SKU"],
    ["slug", "Slug"],
    ["price", "Giá niêm yết"],
    ["sale_price", "Giá khuyến mãi"],
    ["stock", "Tồn kho"],
    ["material", "Chất liệu"],
  ];
  return (
    <div className="grid gap-5 sm:grid-cols-2">
      {fields.map(([key, label]) => (
        <label key={key}>
          <span className="mb-1 block text-sm font-medium text-slate-700">
            {label}
          </span>
          <input
            className="input"
            type={
              ["price", "sale_price", "stock"].includes(key) ? "number" : "text"
            }
            value={value[key] ?? ""}
            onChange={(e) => set(key, e.target.value)}
          />
        </label>
      ))}
      <label>
        <span className="mb-1 block text-sm font-medium text-slate-700">
          Danh mục
        </span>
        <select
          className="input"
          value={value.category_id ?? ""}
          onChange={(e) => set("category_id", e.target.value)}
        >
          <option value="">Chọn danh mục</option>
          {categories.map((x) => (
            <option key={x.id} value={x.id}>
              {x.name}
            </option>
          ))}
        </select>
      </label>
      <label>
        <span className="mb-1 block text-sm font-medium text-slate-700">
          Thương hiệu
        </span>
        <select
          className="input"
          value={value.brand_id ?? ""}
          onChange={(e) => set("brand_id", e.target.value)}
        >
          <option value="">Chọn thương hiệu</option>
          {brands.map((x) => (
            <option key={x.id} value={x.id}>
              {x.name}
            </option>
          ))}
        </select>
      </label>
      <label>
        <span className="mb-1 block text-sm font-medium text-slate-700">
          Giới tính
        </span>
        <select
          className="input"
          value={value.gender ?? "unisex"}
          onChange={(e) => set("gender", e.target.value)}
        >
          <option value="unisex">Unisex</option>
          <option value="male">Nam</option>
          <option value="female">Nữ</option>
        </select>
      </label>
      <label>
        <span className="mb-1 block text-sm font-medium text-slate-700">
          Ảnh đại diện
        </span>
        <input
          className="input"
          value={value.thumbnail ?? ""}
          onChange={(e) => set("thumbnail", e.target.value)}
        />
      </label>
      <label className="sm:col-span-2">
        <span className="mb-1 block text-sm font-medium text-slate-700">
          Mô tả sản phẩm
        </span>
        <textarea
          className="input min-h-28"
          value={value.description ?? ""}
          onChange={(e) => set("description", e.target.value)}
        />
      </label>
      <label className="flex items-center gap-2">
        <input
          type="checkbox"
          checked={Boolean(value.is_featured)}
          onChange={(e) => set("is_featured", e.target.checked ? 1 : 0)}
        />
        <span className="text-sm font-medium">Sản phẩm nổi bật</span>
      </label>
      <label className="flex items-center gap-2">
        <input
          type="checkbox"
          checked={value.status !== 0}
          onChange={(e) => set("status", e.target.checked ? 1 : 0)}
        />
        <span className="text-sm font-medium">Đang hiển thị</span>
      </label>
    </div>
  );
}
