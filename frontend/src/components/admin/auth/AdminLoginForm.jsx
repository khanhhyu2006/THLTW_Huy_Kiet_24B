"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import {
  AlertCircleIcon,
  ArrowLeftIcon,
  CheckCircleIcon,
  EyeIcon,
  EyeOffIcon,
  LockIcon,
  MailIcon,
  ShieldCheckIcon,
} from "@/components/admin/Icons";
import { settings, users } from "@/data/mock";

const demoAdmin = users.find((u) => u.role === "admin") ?? users[0];
const DEMO_ADMIN_EMAIL = demoAdmin?.email ?? "admin@aura.vn";

export default function AdminLoginForm() {
  const router = useRouter();
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [remember, setRemember] = useState(true);
  const [showPassword, setShowPassword] = useState(false);
  const [errors, setErrors] = useState({});
  const [formError, setFormError] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [success, setSuccess] = useState(false);

  function fillDemoCredentials() {
    setEmail(DEMO_ADMIN_EMAIL);
    setPassword("Admin@123");
    setErrors({});
    setFormError("");
  }

  function handleSubmit(e) {
    e.preventDefault();
    const nextErrors = {};

    const trimmedEmail = email.trim();
    if (!trimmedEmail) {
      nextErrors.email = "Vui lòng nhập email quản trị.";
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmedEmail)) {
      nextErrors.email = "Định dạng email không hợp lệ.";
    }

    if (!password) {
      nextErrors.password = "Vui lòng nhập mật khẩu.";
    } else if (password.length < 6) {
      nextErrors.password = "Mật khẩu cần tối thiểu 6 ký tự.";
    }

    if (Object.keys(nextErrors).length > 0) {
      setErrors(nextErrors);
      setFormError("Vui lòng kiểm tra lại thông tin đăng nhập bên dưới.");
      return;
    }

    setErrors({});
    setFormError("");
    setSubmitting(true);

    setTimeout(() => {
      setSubmitting(false);
      setSuccess(true);
      setTimeout(() => {
        router.push("/admin");
      }, 350);
    }, 300);
  }

  return (
    <div className="grid min-h-screen bg-slate-50 lg:grid-cols-12">
      {/* Cột thương hiệu & tóm tắt vận hành */}
      <aside className="hidden flex-col justify-between bg-slate-950 p-10 text-slate-300 lg:col-span-5 lg:flex xl:p-14">
        <div>
          <Link
            href="/"
            className="inline-flex items-center gap-2.5 text-white focus-visible:rounded-md"
          >
            <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-brand text-base font-bold text-white">
              {(settings.site_name || "A").charAt(0).toUpperCase()}
            </span>
            <div>
              <p className="text-base font-semibold tracking-tight text-white">
                {settings.site_name}
              </p>
              <p className="text-xs text-slate-400">Hệ thống quản trị vận hành</p>
            </div>
          </Link>

          <div className="mt-16 max-w-md space-y-4">
            <h2 className="text-2xl font-semibold tracking-tight text-white">
              Quản trị tập trung đơn hàng, thành viên và khuyến mãi.
            </h2>
            <p className="text-sm leading-relaxed text-slate-400">
              Theo dõi doanh thu theo thời gian thực, xử lý vòng đời đơn hàng 6 trạng thái,
              quản lý mã giảm giá và cấu hình nội dung cửa hàng trên cùng một không gian làm việc.
            </p>
          </div>

          <dl className="mt-10 grid max-w-md grid-cols-2 gap-4 border-t border-slate-800/80 pt-8">
            <div>
              <dt className="text-xs text-slate-400">Phân hệ đồng bộ</dt>
              <dd className="tabular-nums mt-1 text-lg font-semibold text-white">
                7 phân hệ · 35 bảng
              </dd>
            </div>
            <div>
              <dt className="text-xs text-slate-400">Quyền truy cập</dt>
              <dd className="mt-1 inline-flex items-center gap-1.5 text-sm font-medium text-emerald-400">
                <ShieldCheckIcon className="h-4 w-4" />
                Vai trò Quản trị viên
              </dd>
            </div>
          </dl>
        </div>

        <div className="flex items-center justify-between border-t border-slate-800/80 pt-6 text-xs text-slate-400">
          <span>Hotline nội bộ: {settings.phone}</span>
          <Link
            href="/"
            className="inline-flex items-center gap-1.5 font-medium text-slate-300 transition-colors hover:text-white"
          >
            <ArrowLeftIcon className="h-3.5 w-3.5" />
            Về trang cửa hàng
          </Link>
        </div>
      </aside>

      {/* Cột biểu mẫu đăng nhập */}
      <main className="flex flex-col justify-between px-4 py-8 sm:px-8 lg:col-span-7 lg:px-14">
        <div className="flex items-center justify-between lg:justify-end">
          <Link href="/" className="flex items-center gap-2 lg:hidden">
            <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-brand text-sm font-bold text-white">
              {(settings.site_name || "A").charAt(0).toUpperCase()}
            </span>
            <span className="text-sm font-semibold text-slate-900">{settings.site_name}</span>
          </Link>
          <Link
            href="/"
            className="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 transition-colors hover:text-brand"
          >
            <ArrowLeftIcon className="h-3.5 w-3.5" />
            Quay về cửa hàng
          </Link>
        </div>

        <div className="mx-auto my-8 w-full max-w-md">
          <div className="admin-card p-6 sm:p-8">
            <div className="mb-6">
              <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
                Đăng nhập quản trị
              </h1>
              <p className="mt-1.5 text-sm text-slate-600">
                Nhập email và mật khẩu quản trị viên để truy cập bảng điều khiển.
              </p>
            </div>

            {formError && (
              <div
                role="alert"
                className="mb-5 flex items-start gap-2.5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-800"
              >
                <AlertCircleIcon className="mt-0.5 h-4 w-4 shrink-0 text-red-600" />
                <span>{formError}</span>
              </div>
            )}

            {success && (
              <div
                role="status"
                className="mb-5 flex items-start gap-2.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm text-emerald-800"
              >
                <CheckCircleIcon className="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                <span>Đăng nhập thành công. Đang chuyển đến Dashboard...</span>
              </div>
            )}

            <form onSubmit={handleSubmit} noValidate className="space-y-4">
              <div className="space-y-1.5">
                <label htmlFor="admin-email" className="block text-sm font-medium text-slate-700">
                  Email quản trị <span className="text-red-600" aria-hidden="true">*</span>
                </label>
                <div className="relative">
                  <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                    <MailIcon className="h-4 w-4" />
                  </span>
                  <input
                    id="admin-email"
                    name="email"
                    type="email"
                    autoComplete="email"
                    inputMode="email"
                    placeholder={DEMO_ADMIN_EMAIL}
                    value={email}
                    onChange={(e) => {
                      setEmail(e.target.value);
                      if (errors.email) setErrors((prev) => ({ ...prev, email: "" }));
                    }}
                    aria-invalid={Boolean(errors.email)}
                    aria-describedby={errors.email ? "admin-email-error" : undefined}
                    className={`input pl-9 ${errors.email ? "input-error" : ""}`}
                  />
                </div>
                {errors.email && (
                  <p id="admin-email-error" role="alert" className="text-xs font-medium text-red-600">
                    {errors.email}
                  </p>
                )}
              </div>

              <div className="space-y-1.5">
                <div className="flex items-center justify-between">
                  <label htmlFor="admin-password" className="block text-sm font-medium text-slate-700">
                    Mật khẩu <span className="text-red-600" aria-hidden="true">*</span>
                  </label>
                  <span className="text-xs text-slate-500">Hỗ trợ dán mật khẩu</span>
                </div>
                <div className="relative">
                  <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                    <LockIcon className="h-4 w-4" />
                  </span>
                  <input
                    id="admin-password"
                    name="password"
                    type={showPassword ? "text" : "password"}
                    autoComplete="current-password"
                    placeholder="Nhập mật khẩu quản trị"
                    value={password}
                    onChange={(e) => {
                      setPassword(e.target.value);
                      if (errors.password) setErrors((prev) => ({ ...prev, password: "" }));
                    }}
                    aria-invalid={Boolean(errors.password)}
                    aria-describedby={errors.password ? "admin-password-error" : undefined}
                    className={`input pr-10 pl-9 ${errors.password ? "input-error" : ""}`}
                  />
                  <button
                    type="button"
                    onClick={() => setShowPassword((prev) => !prev)}
                    aria-label={showPassword ? "Ẩn mật khẩu" : "Hiện mật khẩu"}
                    aria-pressed={showPassword}
                    className="absolute inset-y-0 right-1 flex w-9 cursor-pointer items-center justify-center rounded-md text-slate-500 hover:text-slate-800"
                  >
                    {showPassword ? (
                      <EyeOffIcon className="h-4 w-4" />
                    ) : (
                      <EyeIcon className="h-4 w-4" />
                    )}
                  </button>
                </div>
                {errors.password && (
                  <p id="admin-password-error" role="alert" className="text-xs font-medium text-red-600">
                    {errors.password}
                  </p>
                )}
              </div>

              <div className="flex items-center justify-between pt-1">
                <label className="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                  <input
                    type="checkbox"
                    checked={remember}
                    onChange={(e) => setRemember(e.target.checked)}
                    className="h-4 w-4 rounded border-slate-300 text-brand focus:ring-brand"
                  />
                  Ghi nhớ phiên làm việc
                </label>
                <span className="text-xs text-slate-500">Quên mật khẩu? Liên hệ kỹ thuật</span>
              </div>

              <button
                type="submit"
                disabled={submitting || success}
                className="btn mt-2 w-full py-2.5"
              >
                {submitting ? "Đang xác thực..." : success ? "Đang chuyển hướng..." : "Đăng nhập vào hệ thống"}
              </button>
            </form>

            {/* Gợi ý tài khoản mẫu từ mock.js */}
            <div className="mt-6 rounded-lg border border-slate-200 bg-slate-50 p-3.5">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="text-xs text-slate-600">
                  <p className="font-semibold text-slate-800">Tài khoản thử nghiệm (Mock)</p>
                  <p className="mt-0.5 tabular-nums">
                    Email: <span className="font-medium text-slate-900">{DEMO_ADMIN_EMAIL}</span> · Mật khẩu:{" "}
                    <span className="font-medium text-slate-900">Admin@123</span>
                  </p>
                </div>
                <button
                  type="button"
                  onClick={fillDemoCredentials}
                  className="btn-outline px-2.5 py-1 text-xs"
                >
                  Điền nhanh
                </button>
              </div>
            </div>
          </div>
        </div>

        <p className="text-center text-xs text-slate-500">
          © 2026 {settings.site_name}. Khu vực dành riêng cho nhân sự quản trị.
        </p>
      </main>
    </div>
  );
}
