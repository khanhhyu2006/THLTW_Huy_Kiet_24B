"use client";

import Link from "next/link";
import { useState } from "react";
import { AlertCircleIcon, CheckCircleIcon } from "@/components/admin/Icons";
import Field from "@/components/ui/Field";

const QUICK_ROUTES = [
  { label: "Trang chủ", url: "/" },
  { label: "Sản phẩm", url: "/products" },
  { label: "Bài viết", url: "/posts" },
  { label: "Liên hệ", url: "/contact" },
  { label: "Giới thiệu", url: "/pages/gioi-thieu" },
  { label: "Chính sách đổi trả", url: "/pages/chinh-sach-doi-tra" },
  { label: "Hướng dẫn mua hàng", url: "/pages/huong-dan-mua-hang" },
];

export default function MenuForm({
  initialMenu = null,
  defaultPosition = "header",
  allMenus = [],
  mode = "create",
}) {
  const isEdit = mode === "edit";

  const [form, setForm] = useState({
    name: initialMenu?.name ?? "",
    url: initialMenu?.url ?? "",
    position: initialMenu?.position ?? defaultPosition,
    parent_id: initialMenu?.parent_id ? String(initialMenu.parent_id) : "",
    sort_order: initialMenu ? String(initialMenu.sort_order) : "1",
    is_active: initialMenu ? String(initialMenu.is_active) : "1",
  });

  const [errors, setErrors] = useState({});
  const [saved, setSaved] = useState(false);

  const parentCandidates = allMenus.filter(
    (m) =>
      m.position === form.position &&
      m.parent_id === null &&
      m.id !== initialMenu?.id
  );

  function updateField(key, value) {
    setForm((prev) => ({
      ...prev,
      [key]: value,
      ...(key === "position" ? { parent_id: "" } : {}),
    }));
    setSaved(false);
    if (errors[key]) setErrors((prev) => ({ ...prev, [key]: "" }));
  }

  function validate() {
    const next = {};
    if (!form.name.trim()) {
      next.name = "Vui lòng nhập tên hiển thị của mục menu.";
    }
    if (!form.url.trim()) {
      next.url = "Vui lòng nhập đường dẫn liên kết (URL).";
    } else if (
      !form.url.trim().startsWith("/") &&
      !/^https?:\/\//i.test(form.url.trim())
    ) {
      next.url = "URL cần bắt đầu bằng '/' (nội bộ) hoặc 'https://' (bên ngoài).";
    }
    if (Number.isNaN(Number(form.sort_order)) || Number(form.sort_order) < 0) {
      next.sort_order = "Thứ tự hiển thị phải là số nguyên không âm.";
    }
    return next;
  }

  function handleSubmit(e) {
    e.preventDefault();
    const nextErrors = validate();
    if (Object.keys(nextErrors).length > 0) {
      setErrors(nextErrors);
      setSaved(false);
      return;
    }
    setErrors({});
    setSaved(true);
  }

  return (
    <form onSubmit={handleSubmit} noValidate className="space-y-6">
      {Object.keys(errors).length > 0 && (
        <div
          role="alert"
          className="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800"
        >
          <AlertCircleIcon className="mt-0.5 h-4 w-4 shrink-0 text-red-600" />
          <span>Vui lòng kiểm tra lại các trường thông tin được đánh dấu lỗi.</span>
        </div>
      )}

      {saved && (
        <div
          role="status"
          className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"
        >
          <div className="flex items-center gap-2 font-medium">
            <CheckCircleIcon className="h-4 w-4 text-emerald-600" />
            {isEdit
              ? `Đã cập nhật mục menu "${form.name}" (dữ liệu mô phỏng).`
              : `Đã thêm mục menu "${form.name}" vào vị trí ${form.position} (dữ liệu mô phỏng).`}
          </div>
          <Link
            href={`/admin/menus?position=${form.position}`}
            className="text-xs font-semibold text-emerald-800 underline"
          >
            Về danh sách menu
          </Link>
        </div>
      )}

      <div className="grid gap-6 lg:grid-cols-12">
        <div className="min-w-0 space-y-6 lg:col-span-8">
          <section className="admin-card p-5 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">Nội dung liên kết</h2>
            <div className="mt-5 space-y-4">
              <Field label="Tên mục menu (name)" htmlFor="menu-name" required error={errors.name}>
                <input
                  id="menu-name"
                  type="text"
                  maxLength={100}
                  placeholder="VD: Sản phẩm nổi bật"
                  value={form.name}
                  onChange={(e) => updateField("name", e.target.value)}
                  className={`input ${errors.name ? "input-error" : ""}`}
                />
              </Field>

              <Field
                label="Đường dẫn đích (url)"
                htmlFor="menu-url"
                required
                hint="Dùng đường dẫn tương đối như /products hoặc URL đầy đủ https://..."
                error={errors.url}
              >
                <input
                  id="menu-url"
                  type="text"
                  maxLength={255}
                  placeholder="/products"
                  value={form.url}
                  onChange={(e) => updateField("url", e.target.value)}
                  className={`input font-mono text-xs ${errors.url ? "input-error" : ""}`}
                />
              </Field>

              <div>
                <p className="mb-2 text-xs font-medium text-slate-600">
                  Chọn nhanh trang có sẵn của cửa hàng:
                </p>
                <div className="flex flex-wrap gap-1.5">
                  {QUICK_ROUTES.map((route) => (
                    <button
                      key={route.url}
                      type="button"
                      onClick={() => {
                        updateField("url", route.url);
                        if (!form.name.trim()) updateField("name", route.label);
                      }}
                      className="cursor-pointer rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 transition-colors hover:border-blue-300 hover:bg-blue-50 hover:text-brand"
                    >
                      {route.label}
                    </button>
                  ))}
                </div>
              </div>
            </div>
          </section>
        </div>

        <div className="min-w-0 space-y-6 lg:col-span-4">
          <section className="admin-card p-5 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">Vị trí & Hiển thị</h2>
            <div className="mt-4 space-y-4">
              <Field label="Vị trí (position)" htmlFor="menu-position">
                <select
                  id="menu-position"
                  value={form.position}
                  onChange={(e) => updateField("position", e.target.value)}
                  className="input"
                >
                  <option value="header">Menu đầu trang (header)</option>
                  <option value="footer">Menu chân trang (footer)</option>
                </select>
              </Field>

              <Field
                label="Menu cha (parent_id)"
                htmlFor="menu-parent"
                hint="Chỉ hiển thị các mục cấp gốc cùng vị trí."
              >
                <select
                  id="menu-parent"
                  value={form.parent_id}
                  onChange={(e) => updateField("parent_id", e.target.value)}
                  className="input"
                >
                  <option value="">Không có (cấp gốc)</option>
                  {parentCandidates.map((m) => (
                    <option key={m.id} value={m.id}>
                      {m.name}
                    </option>
                  ))}
                </select>
              </Field>

              <Field
                label="Thứ tự sắp xếp (sort_order)"
                htmlFor="menu-order"
                error={errors.sort_order}
              >
                <input
                  id="menu-order"
                  type="number"
                  min={0}
                  value={form.sort_order}
                  onChange={(e) => updateField("sort_order", e.target.value)}
                  className={`input tabular-nums ${errors.sort_order ? "input-error" : ""}`}
                />
              </Field>

              <Field label="Trạng thái (is_active)" htmlFor="menu-active">
                <select
                  id="menu-active"
                  value={form.is_active}
                  onChange={(e) => updateField("is_active", e.target.value)}
                  className="input"
                >
                  <option value="1">Hiển thị (1)</option>
                  <option value="0">Ẩn (0)</option>
                </select>
              </Field>
            </div>

            <div className="mt-6 flex flex-col gap-2 border-t border-slate-100 pt-5">
              <button type="submit" className="btn w-full">
                {isEdit ? "Lưu thay đổi menu" : "Thêm mục menu"}
              </button>
              <Link
                href={`/admin/menus?position=${form.position}`}
                className="btn-outline w-full"
              >
                Hủy và quay lại
              </Link>
            </div>
          </section>
        </div>
      </div>
    </form>
  );
}
