"use client";

import { useMemo, useState } from "react";
import {
  banners,
  brands,
  categories,
  pages,
  topics,
  posts,
  products,
  stockTransactions,
} from "@/data/mock";
import { formatDate, formatPrice } from "@/lib/format";
import ProductForm from "@/components/admin/products/ProductForm";
import {
  EyeIcon,
  PencilIcon,
  TrashIcon,
  XIcon,
} from "@/components/admin/Icons";

const data = {
  products,
  categories,
  brands,
  stock: stockTransactions,
  "post-categories": topics,
  posts,
  pages,
  banners,
};
const names = {
  products: "Sản phẩm",
  categories: "Danh mục",
  brands: "Thương hiệu",
  stock: "Nhập xuất kho",
  "post-categories": "Chủ đề bài viết",
  posts: "Bài viết",
  pages: "Trang đơn",
  banners: "Banner",
};
const columns = {
  products: [
    ["sku", "SKU"],
    ["name", "Tên sản phẩm"],
    ["price", "Giá"],
    ["quantity", "Kho"],
    ["status", "Trạng thái"],
  ],
  stock: [
    ["code", "Mã phiếu"],
    ["type", "Loại"],
    ["supplier_name", "Nhà cung cấp"],
    ["total_amount", "Tổng tiền"],
    ["created_at", "Ngày tạo"],
  ],
  posts: [
    ["title", "Tiêu đề"],
    ["view_count", "Lượt xem"],
    ["status", "Trạng thái"],
    ["published_at", "Ngày đăng"],
  ],
  default: [
    ["name", "Tên"],
    ["slug", "Slug"],
    ["status", "Trạng thái"],
  ],
};
const formFields = {
  categories: [
    ["name", "Tên danh mục"],
    ["slug", "Slug"],
    ["parent_id", "Danh mục cha"],
    ["image", "Ảnh"],
    ["description", "Mô tả"],
    ["sort_order", "Thứ tự"],
  ],
  brands: [
    ["name", "Tên thương hiệu"],
    ["slug", "Slug"],
    ["logo", "Logo"],
    ["origin", "Xuất xứ"],
    ["description", "Mô tả"],
    ["sort_order", "Thứ tự"],
  ],
  posts: [
    ["title", "Tiêu đề"],
    ["slug", "Slug"],
    ["excerpt", "Mô tả ngắn"],
    ["content", "Nội dung"],
  ],
  pages: [
    ["title", "Tiêu đề"],
    ["slug", "Slug"],
    ["content", "Nội dung"],
  ],
  banners: [
    ["title", "Tiêu đề"],
    ["image", "Ảnh"],
    ["link", "Liên kết"],
    ["sort_order", "Thứ tự"],
  ],
  "post-categories": [
    ["name", "Tên chủ đề"],
    ["slug", "Slug"],
    ["description", "Mô tả"],
  ],
  stock: [
    ["code", "Mã phiếu"],
    ["type", "Loại"],
    ["supplier_name", "Nhà cung cấp"],
    ["total_amount", "Tổng tiền"],
  ],
};

function display(row, key) {
  if (key === "price" || key === "total_amount")
    return formatPrice(row[key] || 0);
  if (key === "status") return row[key] ? "Đang hiển thị" : "Đang ẩn";
  if (key === "type") return row[key] === "import" ? "Nhập kho" : "Xuất kho";
  if (key.endsWith("_at") && row[key]) return formatDate(row[key]);
  return row[key] ?? "-";
}

export default function PagePlaceholder({ title, kind, form = false }) {
  const [rows, setRows] = useState(data[kind] || []);
  const [trash, setTrash] = useState([]);
  const [showTrash, setShowTrash] = useState(false);
  const [query, setQuery] = useState("");
  const [status, setStatus] = useState("all");
  const [category, setCategory] = useState("all");
  const [brand, setBrand] = useState("all");
  const [featured, setFeatured] = useState("all");
  const [minPrice, setMinPrice] = useState("");
  const [maxPrice, setMaxPrice] = useState("");
  const [perPage, setPerPage] = useState(10);
  const [page, setPage] = useState(1);
  const [editing, setEditing] = useState(null);
  const [detail, setDetail] = useState(null);
  const [showForm, setShowForm] = useState(form);
  const fields = columns[kind] || columns.default;
  const filtered = useMemo(
    () =>
      rows.filter(
        (row) =>
          JSON.stringify(row).toLowerCase().includes(query.toLowerCase()) &&
          (status === "all" || String(row.status) === status) &&
          (kind !== "products" ||
            ((category === "all" || String(row.category_id) === category) &&
              (brand === "all" || String(row.brand_id) === brand) &&
              (featured === "all" || String(row.is_featured) === featured) &&
              (!minPrice || Number(row.price) >= Number(minPrice)) &&
              (!maxPrice || Number(row.price) <= Number(maxPrice)))),
      ),
    [rows, query, status, category, brand, featured, minPrice, maxPrice, kind],
  );
  const pageCount = Math.max(1, Math.ceil(filtered.length / perPage));
  const current = filtered.slice((page - 1) * perPage, page * perPage);
  const save = (payload) => {
    setRows((old) =>
      editing
        ? old.map((x) => (x.id === editing.id ? { ...x, ...payload } : x))
        : [{ id: Date.now(), status: 1, ...payload }, ...old],
    );
    setEditing(null);
    setShowForm(false);
  };
  const remove = (id) => {
    if (window.confirm("Bạn có chắc muốn xóa bản ghi này không?"))
      setRows((old) => old.filter((x) => x.id !== id));
  };
  const softRemove = (id) => {
    if (window.confirm("Đưa sản phẩm vào thùng rác?")) {
      const row = rows.find((x) => x.id === id);
      setRows((old) => old.filter((x) => x.id !== id));
      setTrash((old) => [row, ...old]);
    }
  };
  if (showForm)
    return (
      <CrudForm
        title={editing ? `Sửa ${names[kind]}` : `Thêm ${names[kind]}`}
        kind={kind}
        fields={formFields[kind] || fields}
        initial={editing}
        onClose={() => {
          setEditing(null);
          setShowForm(false);
        }}
        onSave={save}
      />
    );
  return (
    <section>
      <div className="mb-6 flex items-end justify-between">
        <div>
          <div className="text-sm text-brand">Dashboard / {names[kind]}</div>
          <h1 className="mt-1 text-3xl font-bold text-slate-900">{title}</h1>
          <p className="mt-1 text-base text-slate-500">
            Dữ liệu mẫu, thao tác chỉ ở giao diện.
          </p>
        </div>
        <div className="flex gap-2">
          {kind === "products" && (
            <button className="btn-outline" onClick={() => setShowTrash(true)}>
              Thùng rác ({trash.length})
            </button>
          )}
          <button
            className="btn"
            onClick={() => {
              setEditing(null);
              setShowForm(true);
            }}
          >
            + Thêm mới
          </button>
        </div>
      </div>
      <div className="mb-5 flex flex-wrap gap-3 rounded-xl border bg-white p-5 shadow-sm">
        <input
          className="input min-w-64 flex-1"
          placeholder={`Tìm trong ${names[kind].toLowerCase()}...`}
          value={query}
          onChange={(e) => {
            setQuery(e.target.value);
            setPage(1);
          }}
        />
        <select
          className="input max-w-40"
          value={status}
          onChange={(e) => {
            setStatus(e.target.value);
            setPage(1);
          }}
        >
          <option value="all">Tất cả trạng thái</option>
          <option value="1">Đang hiển thị</option>
          <option value="0">Đang ẩn</option>
        </select>
        {kind === "products" && (
          <>
            <select
              className="input max-w-44"
              value={category}
              onChange={(e) => setCategory(e.target.value)}
            >
              <option value="all">Tất cả danh mục</option>
              {categories.map((x) => (
                <option key={x.id} value={x.id}>
                  {x.name}
                </option>
              ))}
            </select>
            <select
              className="input max-w-44"
              value={brand}
              onChange={(e) => setBrand(e.target.value)}
            >
              <option value="all">Tất cả thương hiệu</option>
              {brands.map((x) => (
                <option key={x.id} value={x.id}>
                  {x.name}
                </option>
              ))}
            </select>
            <select
              className="input max-w-44"
              value={featured}
              onChange={(e) => setFeatured(e.target.value)}
            >
              <option value="all">Tất cả nổi bật</option>
              <option value="1">Sản phẩm nổi bật</option>
              <option value="0">Không nổi bật</option>
            </select>
            <input
              className="input max-w-36"
              type="number"
              placeholder="Giá từ"
              value={minPrice}
              onChange={(e) => setMinPrice(e.target.value)}
            />
            <input
              className="input max-w-36"
              type="number"
              placeholder="Giá đến"
              value={maxPrice}
              onChange={(e) => setMaxPrice(e.target.value)}
            />
            <select
              className="input max-w-36"
              value={perPage}
              onChange={(e) => {
                setPerPage(Number(e.target.value));
                setPage(1);
              }}
            >
              <option value="5">5 / trang</option>
              <option value="10">10 / trang</option>
              <option value="20">20 / trang</option>
            </select>
          </>
        )}
      </div>
      <div className="overflow-x-auto rounded-xl border bg-white shadow-sm">
        <table className="w-full text-sm">
          <thead className="bg-slate-50">
            <tr>
              {fields.map(([, label]) => (
                <th className="px-5 py-4 text-left font-semibold" key={label}>
                  {label}
                </th>
              ))}
              <th className="px-5 py-4 text-left">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            {current.map((row) => (
              <tr className="border-t hover:bg-slate-50" key={row.id}>
                {fields.map(([key]) => (
                  <td className="px-5 py-4" key={key}>
                    {key === "status" ? (
                      <span
                        className={`rounded-full px-2 py-1 text-xs ${row[key] ? "bg-emerald-100 text-emerald-700" : "bg-slate-100 text-slate-500"}`}
                      >
                        {display(row, key)}
                      </span>
                    ) : (
                      display(row, key)
                    )}
                  </td>
                ))}
                <td className="whitespace-nowrap px-5 py-4">
                  <div className="flex items-center gap-1">
                    <IconButton
                      label="Xem chi tiết"
                      onClick={() => setDetail(row)}
                    >
                      <EyeIcon />
                    </IconButton>
                    <IconButton
                      label="Sửa"
                      onClick={() => {
                        setEditing(row);
                        setShowForm(true);
                      }}
                    >
                      <PencilIcon />
                    </IconButton>
                    <IconButton
                      label="Xóa"
                      danger
                      onClick={() =>
                        kind === "products"
                          ? softRemove(row.id)
                          : remove(row.id)
                      }
                    >
                      <TrashIcon />
                    </IconButton>
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        {current.length === 0 && (
          <div className="p-10 text-center text-slate-500">
            Không có dữ liệu
          </div>
        )}
      </div>
      <div className="mt-5 flex justify-center gap-2">
        {Array.from({ length: pageCount }, (_, i) => i + 1).map((p) => (
          <button
            key={p}
            onClick={() => setPage(p)}
            className={`rounded-lg border px-3 py-1.5 text-sm ${p === page ? "border-brand bg-brand text-white" : "bg-white"}`}
          >
            {p}
          </button>
        ))}
      </div>
      {detail && (
        <DetailModal
          row={detail}
          title={names[kind]}
          onClose={() => setDetail(null)}
        />
      )}
      {showTrash && (
        <TrashModal
          rows={trash}
          onClose={() => setShowTrash(false)}
          onRestore={(id) => {
            const row = trash.find((x) => x.id === id);
            setTrash((old) => old.filter((x) => x.id !== id));
            setRows((old) => [row, ...old]);
          }}
          onDelete={(id) => {
            if (window.confirm("Xóa vĩnh viễn sản phẩm này?"))
              setTrash((old) => old.filter((x) => x.id !== id));
          }}
        />
      )}
    </section>
  );
}

function TrashModal({ rows, onClose, onRestore, onDelete }) {
  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      onClick={onClose}
    >
      <div
        className="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl"
        onClick={(e) => e.stopPropagation()}
      >
        <div className="mb-4 flex items-center justify-between">
          <h2 className="text-xl font-bold">Thùng rác sản phẩm</h2>
          <button
            className="rounded-lg p-2 hover:bg-slate-100"
            onClick={onClose}
          >
            <XIcon />
          </button>
        </div>
        {rows.length === 0 ? (
          <p className="py-8 text-center text-slate-500">
            Thùng rác đang trống
          </p>
        ) : (
          rows.map((row) => (
            <div
              key={row.id}
              className="flex items-center justify-between border-t py-3"
            >
              <span>{row.name || row.sku || `Sản phẩm #${row.id}`}</span>
              <div className="flex gap-2">
                <button
                  className="btn-outline"
                  onClick={() => onRestore(row.id)}
                >
                  Khôi phục
                </button>
                <button
                  className="rounded-lg border border-red-200 px-3 py-2 text-red-600"
                  onClick={() => onDelete(row.id)}
                >
                  Xóa vĩnh viễn
                </button>
              </div>
            </div>
          ))
        )}
      </div>
    </div>
  );
}

function IconButton({ label, danger, children, onClick }) {
  return (
    <button
      type="button"
      title={label}
      aria-label={label}
      onClick={onClick}
      className={`rounded-lg border bg-white p-2 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand/40 ${danger ? "border-red-200 text-red-600 hover:bg-red-50" : "border-blue-200 text-blue-600 hover:bg-blue-50"}`}
    >
      {children}
    </button>
  );
}

function DetailModal({ row, title, onClose }) {
  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      onClick={onClose}
    >
      <div
        className="max-h-[85vh] w-full max-w-2xl overflow-auto rounded-2xl bg-white p-6 shadow-xl"
        onClick={(e) => e.stopPropagation()}
      >
        <div className="mb-5 flex items-center justify-between">
          <h2 className="text-2xl font-bold text-slate-900">
            Chi tiết {title}
          </h2>
          <button
            type="button"
            title="Đóng"
            aria-label="Đóng"
            onClick={onClose}
            className="rounded-lg p-2 text-slate-500 hover:bg-slate-100"
          >
            <XIcon />
          </button>
        </div>
        <dl className="grid gap-3 sm:grid-cols-2">
          {Object.entries(row).map(([key, value]) => (
            <div key={key} className="rounded-lg bg-slate-50 p-3">
              <dt className="text-xs font-semibold uppercase text-slate-500">
                {key}
              </dt>
              <dd className="mt-1 break-words text-sm text-slate-900">
                {String(value ?? "-")}
              </dd>
            </div>
          ))}
        </dl>
      </div>
    </div>
  );
}

function CrudForm({ title, kind, fields, initial, onClose, onSave }) {
  const [form, setForm] = useState(initial || {});
  if (kind === "products")
    return (
      <section>
        <div className="mb-6">
          <div className="text-sm text-brand">Dashboard / Sản phẩm</div>
          <h1 className="mt-1 text-3xl font-bold">{title}</h1>
        </div>
        <form
          className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8"
          onSubmit={(e) => {
            e.preventDefault();
            onSave(form);
          }}
        >
          <ProductForm value={form} onChange={setForm} />
          <div className="mt-6 flex gap-3">
            <button className="btn">Lưu sản phẩm</button>
            <button type="button" className="btn-outline" onClick={onClose}>
              Hủy
            </button>
          </div>
        </form>
      </section>
    );
  return (
    <section>
      <div className="mb-6">
        <div className="text-sm text-brand">Dashboard / {title}</div>
        <h1 className="mt-1 text-3xl font-bold">{title}</h1>
      </div>
      <form
        className="grid gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:grid-cols-2 md:p-8"
        onSubmit={(e) => {
          e.preventDefault();
          onSave(form);
        }}
      >
        {fields
          .filter(
            ([key]) => !["status", "created_at", "published_at"].includes(key),
          )
          .map(([key, label]) => (
            <label
              className={`${["description", "content", "excerpt"].includes(key) ? "md:col-span-2" : ""} block`}
              key={key}
            >
              <span className="mb-1 block text-sm font-medium">{label}</span>
              {["description", "content", "excerpt"].includes(key) ? (
                <textarea
                  className="input min-h-28"
                  value={form[key] ?? ""}
                  onChange={(e) => setForm({ ...form, [key]: e.target.value })}
                />
              ) : (
                <input
                  className="input"
                  type={
                    ["sort_order", "parent_id", "total_amount"].includes(key)
                      ? "number"
                      : "text"
                  }
                  value={form[key] ?? ""}
                  onChange={(e) => setForm({ ...form, [key]: e.target.value })}
                />
              )}
            </label>
          ))}
        <div className="flex gap-3 md:col-span-2">
          <button className="btn">Lưu dữ liệu</button>
          <button type="button" className="btn-outline" onClick={onClose}>
            Hủy
          </button>
        </div>
      </form>
    </section>
  );
}
