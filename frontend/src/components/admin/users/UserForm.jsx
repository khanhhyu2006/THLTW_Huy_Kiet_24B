"use client";

import Link from "next/link";
import { useState } from "react";
import { AlertCircleIcon, CheckCircleIcon } from "@/components/admin/Icons";
import Field from "@/components/ui/Field";

export default function UserForm({ initialUser = null, mode = "create" }) {
  const isEdit = mode === "edit";

  const [form, setForm] = useState({
    name: initialUser?.name ?? "",
    email: initialUser?.email ?? "",
    phone: initialUser?.phone ?? "",
    address: initialUser?.address ?? "",
    role: initialUser?.role ?? "customer",
    status: initialUser ? String(initialUser.status) : "1",
    password: "",
    password_confirmation: "",
  });

  const [errors, setErrors] = useState({});
  const [saved, setSaved] = useState(false);

  function updateField(key, value) {
    setForm((prev) => ({ ...prev, [key]: value }));
    setSaved(false);
    if (errors[key]) {
      setErrors((prev) => ({ ...prev, [key]: "" }));
    }
  }

  function validate() {
    const next = {};
    if (!form.name.trim()) {
      next.name = "Vui lòng nhập họ và tên thành viên.";
    }
    if (!form.email.trim()) {
      next.email = "Vui lòng nhập địa chỉ email.";
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
      next.email = "Email không đúng định dạng.";
    }
    if (form.phone.trim() && !/^[0-9+\s.-]{8,15}$/.test(form.phone.trim())) {
      next.phone = "Số điện thoại phải từ 8 đến 15 ký tự số.";
    }

    if (!isEdit) {
      if (!form.password) {
        next.password = "Vui lòng tạo mật khẩu cho tài khoản mới.";
      } else if (form.password.length < 6) {
        next.password = "Mật khẩu cần tối thiểu 6 ký tự.";
      }
      if (form.password !== form.password_confirmation) {
        next.password_confirmation = "Mật khẩu xác nhận không khớp.";
      }
    } else if (form.password) {
      if (form.password.length < 6) {
        next.password = "Mật khẩu mới cần tối thiểu 6 ký tự.";
      }
      if (form.password !== form.password_confirmation) {
        next.password_confirmation = "Mật khẩu xác nhận không khớp.";
      }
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

  const errorEntries = Object.entries(errors).filter(([, msg]) => Boolean(msg));

  return (
    <form onSubmit={handleSubmit} noValidate className="space-y-6">
      {errorEntries.length > 0 && (
        <div
          role="alert"
          className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800"
        >
          <div className="flex items-center gap-2 font-semibold">
            <AlertCircleIcon className="h-4 w-4 text-red-600" />
            Vui lòng kiểm tra {errorEntries.length} trường thông tin bên dưới:
          </div>
          <ul className="mt-2 list-disc space-y-1 pl-5 text-xs">
            {errorEntries.map(([field, msg]) => (
              <li key={field}>
                <a href={`#user-${field}`} className="underline hover:text-red-950">
                  {msg}
                </a>
              </li>
            ))}
          </ul>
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
              ? `Đã cập nhật hồ sơ thành viên "${form.name}" (dữ liệu mô phỏng).`
              : `Đã tạo tài khoản thành viên "${form.name}" (dữ liệu mô phỏng).`}
          </div>
          <Link href="/admin/users" className="text-xs font-semibold text-emerald-800 underline">
            Về danh sách thành viên
          </Link>
        </div>
      )}

      <div className="grid gap-6 lg:grid-cols-12">
        {/* Cột chính: Thông tin cá nhân & Mật khẩu */}
        <div className="min-w-0 space-y-6 lg:col-span-8">
          <section className="admin-card p-5 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">Thông tin cá nhân</h2>
            <p className="mt-0.5 text-xs text-slate-500">
              Các trường tương ứng trực tiếp với bảng <code className="rounded bg-slate-100 px-1 py-0.5 text-[11px]">users</code>.
            </p>

            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <Field label="Họ và tên" htmlFor="user-name" required error={errors.name}>
                <input
                  id="user-name"
                  name="name"
                  type="text"
                  maxLength={255}
                  placeholder="Ví dụ: Nguyễn Văn An"
                  value={form.name}
                  onChange={(e) => updateField("name", e.target.value)}
                  className={`input ${errors.name ? "input-error" : ""}`}
                />
              </Field>

              <Field label="Email đăng nhập" htmlFor="user-email" required error={errors.email}>
                <input
                  id="user-email"
                  name="email"
                  type="email"
                  maxLength={150}
                  placeholder="name@example.com"
                  value={form.email}
                  onChange={(e) => updateField("email", e.target.value)}
                  className={`input ${errors.email ? "input-error" : ""}`}
                />
              </Field>

              <Field
                label="Số điện thoại"
                htmlFor="user-phone"
                hint="Tối đa 15 ký tự."
                error={errors.phone}
              >
                <input
                  id="user-phone"
                  name="phone"
                  type="tel"
                  maxLength={15}
                  placeholder="0909123456"
                  value={form.phone}
                  onChange={(e) => updateField("phone", e.target.value)}
                  className={`input tabular-nums ${errors.phone ? "input-error" : ""}`}
                />
              </Field>

              <Field label="Địa chỉ mặc định" htmlFor="user-address">
                <input
                  id="user-address"
                  name="address"
                  type="text"
                  maxLength={255}
                  placeholder="Số nhà, đường, quận/huyện, tỉnh/thành phố"
                  value={form.address}
                  onChange={(e) => updateField("address", e.target.value)}
                  className="input"
                />
              </Field>
            </div>
          </section>

          <section className="admin-card p-5 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">
              {isEdit ? "Đổi mật khẩu (tùy chọn)" : "Mật khẩu đăng nhập"}
            </h2>
            <p className="mt-0.5 text-xs text-slate-500">
              {isEdit
                ? "Để trống nếu bạn không muốn thay đổi mật khẩu hiện tại của thành viên."
                : "Mật khẩu tối thiểu 6 ký tự, nên kết hợp chữ hoa, chữ thường và số."}
            </p>

            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <Field
                label={isEdit ? "Mật khẩu mới" : "Mật khẩu"}
                htmlFor="user-password"
                required={!isEdit}
                error={errors.password}
              >
                <input
                  id="user-password"
                  name="password"
                  type="password"
                  autoComplete="new-password"
                  placeholder="Tối thiểu 6 ký tự"
                  value={form.password}
                  onChange={(e) => updateField("password", e.target.value)}
                  className={`input ${errors.password ? "input-error" : ""}`}
                />
              </Field>

              <Field
                label="Xác nhận mật khẩu"
                htmlFor="user-password_confirmation"
                required={!isEdit}
                error={errors.password_confirmation}
              >
                <input
                  id="user-password_confirmation"
                  name="password_confirmation"
                  type="password"
                  autoComplete="new-password"
                  placeholder="Nhập lại mật khẩu"
                  value={form.password_confirmation}
                  onChange={(e) => updateField("password_confirmation", e.target.value)}
                  className={`input ${errors.password_confirmation ? "input-error" : ""}`}
                />
              </Field>
            </div>
          </section>
        </div>

        {/* Cột phụ: Phân quyền & Trạng thái */}
        <div className="min-w-0 space-y-6 lg:col-span-4">
          <section className="admin-card p-5 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">Phân quyền & Trạng thái</h2>
            <div className="mt-4 space-y-4">
              <Field
                label="Vai trò (role)"
                htmlFor="user-role"
                hint="Quản trị viên có toàn quyền truy cập trang /admin."
              >
                <select
                  id="user-role"
                  name="role"
                  value={form.role}
                  onChange={(e) => updateField("role", e.target.value)}
                  className="input"
                >
                  <option value="customer">Khách hàng (customer)</option>
                  <option value="admin">Quản trị viên (admin)</option>
                </select>
              </Field>

              <Field
                label="Trạng thái tài khoản (status)"
                htmlFor="user-status"
                hint="Tài khoản bị khóa sẽ không thể đăng nhập hoặc đặt hàng."
              >
                <select
                  id="user-status"
                  name="status"
                  value={form.status}
                  onChange={(e) => updateField("status", e.target.value)}
                  className="input"
                >
                  <option value="1">Hoạt động (1)</option>
                  <option value="0">Đã khóa (0)</option>
                </select>
              </Field>
            </div>

            <div className="mt-6 flex flex-col gap-2 border-t border-slate-100 pt-5">
              <button type="submit" className="btn w-full">
                {isEdit ? "Lưu thay đổi" : "Tạo thành viên"}
              </button>
              <Link
                href={isEdit && initialUser ? `/admin/users/${initialUser.id}` : "/admin/users"}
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
