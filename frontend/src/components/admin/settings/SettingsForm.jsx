"use client";

import { useState } from "react";
import {
  AlertCircleIcon,
  CheckCircleIcon,
  GlobeIcon,
  ImageIcon,
  MailIcon,
  SettingsIcon,
} from "@/components/admin/Icons";
import Field from "@/components/ui/Field";

const SECTIONS = [
  { id: "general", label: "Thông tin chung", icon: SettingsIcon },
  { id: "branding", label: "Nhận diện thương hiệu", icon: ImageIcon },
  { id: "social", label: "Mạng xã hội", icon: MailIcon },
  { id: "seo", label: "Cấu hình SEO", icon: GlobeIcon },
];

function toFormState(s) {
  return {
    site_name: s.site_name ?? "",
    email: s.email ?? "",
    phone: s.phone ?? "",
    address: s.address ?? "",
    logo: s.logo ?? "",
    favicon: s.favicon ?? "",
    facebook_url: s.facebook_url ?? "",
    instagram_url: s.instagram_url ?? "",
    youtube_url: s.youtube_url ?? "",
    meta_title: s.meta_title ?? "",
    meta_description: s.meta_description ?? "",
  };
}

export default function SettingsForm({ initialSettings }) {
  const [savedSnapshot, setSavedSnapshot] = useState(() => toFormState(initialSettings));
  const [form, setForm] = useState(() => toFormState(initialSettings));

  const [errors, setErrors] = useState({});
  const [saved, setSaved] = useState(false);

  const isDirty = Object.keys(form).some(
    (key) => (form[key] ?? "") !== (savedSnapshot[key] ?? "")
  );

  function updateField(key, value) {
    setForm((prev) => ({ ...prev, [key]: value }));
    setSaved(false);
    if (errors[key]) setErrors((prev) => ({ ...prev, [key]: "" }));
  }

  function handleReset() {
    setForm({ ...savedSnapshot });
    setErrors({});
    setSaved(false);
  }

  function validate() {
    const next = {};
    if (!form.site_name.trim()) {
      next.site_name = "Tên website không được để trống.";
    }
    if (form.email.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
      next.email = "Email liên hệ không đúng định dạng.";
    }
    for (const key of ["facebook_url", "instagram_url", "youtube_url"]) {
      const val = form[key].trim();
      if (val && !/^https?:\/\//i.test(val)) {
        next[key] = "Liên kết mạng xã hội cần bắt đầu bằng http:// hoặc https://.";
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
    setSavedSnapshot({ ...form });
    setSaved(true);
  }

  const titleLen = form.meta_title.length;
  const descLen = form.meta_description.length;

  return (
    <form onSubmit={handleSubmit} noValidate className="space-y-6">
      {Object.keys(errors).length > 0 && (
        <div
          role="alert"
          className="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800"
        >
          <AlertCircleIcon className="mt-0.5 h-4 w-4 shrink-0 text-red-600" />
          <span>Vui lòng kiểm tra lại các trường cấu hình bị báo lỗi bên dưới.</span>
        </div>
      )}

      {saved && (
        <div
          role="status"
          className="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-900"
        >
          <CheckCircleIcon className="h-4 w-4 shrink-0 text-emerald-600" />
          Đã lưu cấu hình website thành công (dữ liệu mô phỏng).
        </div>
      )}

      <div className="grid gap-6 lg:grid-cols-12">
        {/* Menu neo nhóm cấu hình */}
        <aside className="min-w-0 lg:col-span-3">
          <nav
            aria-label="Nhóm cấu hình website"
            className="admin-card sticky top-20 p-2"
          >
            <ul className="space-y-0.5">
              {SECTIONS.map((sec) => {
                const Icon = sec.icon;
                return (
                  <li key={sec.id}>
                    <a
                      href={`#settings-${sec.id}`}
                      className="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-100 hover:text-slate-900"
                    >
                      <Icon className="h-4 w-4 text-slate-400" />
                      {sec.label}
                    </a>
                  </li>
                );
              })}
            </ul>
          </nav>
        </aside>

        {/* Nội dung các nhóm thiết lập */}
        <div className="min-w-0 space-y-6 lg:col-span-9">
          {/* 1. Thông tin chung */}
          <section id="settings-general" className="admin-card scroll-mt-24 p-5 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">Thông tin chung</h2>
            <p className="mt-0.5 text-xs text-slate-500">
              Hiển thị trên tiêu đề cửa hàng, chân trang, hóa đơn và email gửi khách hàng.
            </p>
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <Field
                label="Tên website (site_name)"
                htmlFor="set-site-name"
                required
                error={errors.site_name}
              >
                <input
                  id="set-site-name"
                  type="text"
                  maxLength={150}
                  value={form.site_name}
                  onChange={(e) => updateField("site_name", e.target.value)}
                  className={`input ${errors.site_name ? "input-error" : ""}`}
                />
              </Field>

              <Field label="Hotline hỗ trợ (phone)" htmlFor="set-phone">
                <input
                  id="set-phone"
                  type="tel"
                  maxLength={20}
                  placeholder="1900 6868"
                  value={form.phone}
                  onChange={(e) => updateField("phone", e.target.value)}
                  className="input tabular-nums"
                />
              </Field>

              <Field label="Email CSKH (email)" htmlFor="set-email" error={errors.email}>
                <input
                  id="set-email"
                  type="email"
                  maxLength={150}
                  placeholder="cskh@aura.vn"
                  value={form.email}
                  onChange={(e) => updateField("email", e.target.value)}
                  className={`input ${errors.email ? "input-error" : ""}`}
                />
              </Field>

              <Field label="Địa chỉ cửa hàng (address)" htmlFor="set-address">
                <input
                  id="set-address"
                  type="text"
                  maxLength={255}
                  value={form.address}
                  onChange={(e) => updateField("address", e.target.value)}
                  className="input"
                />
              </Field>
            </div>
          </section>

          {/* 2. Nhận diện thương hiệu */}
          <section id="settings-branding" className="admin-card scroll-mt-24 p-5 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">Nhận diện thương hiệu</h2>
            <p className="mt-0.5 text-xs text-slate-500">
              Đường dẫn tệp logo và favicon lưu trong bảng <code className="rounded bg-slate-100 px-1 py-0.5 text-[11px]">settings</code>.
            </p>
            <div className="mt-5 grid gap-5 sm:grid-cols-2">
              <div className="space-y-3">
                <div className="flex h-24 items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4">
                  {form.logo ? (
                    <span className="truncate font-mono text-xs text-slate-700">{form.logo}</span>
                  ) : (
                    <div className="flex items-center gap-2.5 text-slate-500">
                      <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-brand text-sm font-bold text-white">
                        {(form.site_name || "A").charAt(0).toUpperCase()}
                      </span>
                      <span className="text-sm font-semibold text-slate-900">
                        {form.site_name || "Aura Accessories"}
                      </span>
                    </div>
                  )}
                </div>
                <Field
                  label="Đường dẫn Logo (logo)"
                  htmlFor="set-logo"
                  hint="VD: /images/logo-aura.svg hoặc URL ảnh."
                >
                  <input
                    id="set-logo"
                    type="text"
                    maxLength={255}
                    placeholder="Chưa cấu hình ảnh logo"
                    value={form.logo}
                    onChange={(e) => updateField("logo", e.target.value)}
                    className="input font-mono text-xs"
                  />
                </Field>
              </div>

              <div className="space-y-3">
                <div className="flex h-24 items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4">
                  <div className="flex items-center gap-2 rounded-md border border-slate-200 bg-white px-3 py-1.5 shadow-2xs">
                    <span className="flex h-5 w-5 items-center justify-center rounded bg-brand text-[10px] font-bold text-white">
                      {(form.site_name || "A").charAt(0).toUpperCase()}
                    </span>
                    <span className="max-w-44 truncate text-xs font-medium text-slate-700">
                      {form.site_name || "Aura Accessories"}
                    </span>
                  </div>
                </div>
                <Field
                  label="Đường dẫn Favicon (favicon)"
                  htmlFor="set-favicon"
                  hint="Khuyên dùng tệp .ico hoặc .png kích thước 32×32px."
                >
                  <input
                    id="set-favicon"
                    type="text"
                    maxLength={255}
                    placeholder="/favicon.ico"
                    value={form.favicon}
                    onChange={(e) => updateField("favicon", e.target.value)}
                    className="input font-mono text-xs"
                  />
                </Field>
              </div>
            </div>
          </section>

          {/* 3. Mạng xã hội */}
          <section id="settings-social" className="admin-card scroll-mt-24 p-5 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">Kênh mạng xã hội</h2>
            <p className="mt-0.5 text-xs text-slate-500">
              Liên kết hiển thị ở chân trang và trang Liên hệ cửa hàng.
            </p>
            <div className="mt-5 space-y-4">
              <Field label="Facebook (facebook_url)" htmlFor="set-fb" error={errors.facebook_url}>
                <input
                  id="set-fb"
                  type="url"
                  maxLength={255}
                  placeholder="https://facebook.com/..."
                  value={form.facebook_url}
                  onChange={(e) => updateField("facebook_url", e.target.value)}
                  className={`input ${errors.facebook_url ? "input-error" : ""}`}
                />
              </Field>

              <Field label="Instagram (instagram_url)" htmlFor="set-ig" error={errors.instagram_url}>
                <input
                  id="set-ig"
                  type="url"
                  maxLength={255}
                  placeholder="https://instagram.com/..."
                  value={form.instagram_url}
                  onChange={(e) => updateField("instagram_url", e.target.value)}
                  className={`input ${errors.instagram_url ? "input-error" : ""}`}
                />
              </Field>

              <Field label="YouTube (youtube_url)" htmlFor="set-yt" error={errors.youtube_url}>
                <input
                  id="set-yt"
                  type="url"
                  maxLength={255}
                  placeholder="https://youtube.com/@..."
                  value={form.youtube_url}
                  onChange={(e) => updateField("youtube_url", e.target.value)}
                  className={`input ${errors.youtube_url ? "input-error" : ""}`}
                />
              </Field>
            </div>
          </section>

          {/* 4. SEO & Xem trước Google SERP */}
          <section id="settings-seo" className="admin-card scroll-mt-24 p-5 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">Cấu hình SEO mặc định</h2>
            <p className="mt-0.5 text-xs text-slate-500">
              Tiêu đề và mô tả hiển thị trên kết quả tìm kiếm Google khi người dùng tìm thương hiệu.
            </p>

            <div className="mt-5 space-y-4">
              <Field
                label="Meta Title (meta_title)"
                htmlFor="set-meta-title"
                hint={`Độ dài hiện tại: ${titleLen}/60 ký tự khuyến nghị.`}
              >
                <input
                  id="set-meta-title"
                  type="text"
                  maxLength={255}
                  value={form.meta_title}
                  onChange={(e) => updateField("meta_title", e.target.value)}
                  className="input"
                />
              </Field>

              <Field
                label="Meta Description (meta_description)"
                htmlFor="set-meta-desc"
                hint={`Độ dài hiện tại: ${descLen}/160 ký tự khuyến nghị.`}
              >
                <textarea
                  id="set-meta-desc"
                  rows={3}
                  value={form.meta_description}
                  onChange={(e) => updateField("meta_description", e.target.value)}
                  className="input"
                />
              </Field>

              {/* Xem trước Google Search Snippet */}
              <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p className="mb-2 text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                  Xem trước kết quả tìm kiếm
                </p>
                <div className="max-w-xl rounded-lg border border-slate-200 bg-white p-3.5">
                  <p className="text-xs text-slate-500">https://aura.vn</p>
                  <p className="mt-0.5 text-base font-medium text-blue-700">
                    {form.meta_title || form.site_name || "Tiêu đề website"}
                  </p>
                  <p className="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-600">
                    {form.meta_description || "Chưa có mô tả SEO mặc định cho cửa hàng."}
                  </p>
                </div>
              </div>
            </div>
          </section>

          {/* Thanh hành động lưu cố định cuối form */}
          <div className="admin-card sticky bottom-4 z-10 flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 shadow-md">
            <p className="text-xs font-medium text-slate-600">
              {isDirty ? (
                <span className="text-amber-700">Có thay đổi chưa lưu.</span>
              ) : (
                "Cấu hình đang đồng bộ với dữ liệu hiện tại."
              )}
            </p>
            <div className="flex items-center gap-2">
              <button
                type="button"
                disabled={!isDirty}
                onClick={handleReset}
                className="btn-outline"
              >
                Khôi phục
              </button>
              <button type="submit" className="btn">
                Lưu cấu hình website
              </button>
            </div>
          </div>
        </div>
      </div>
    </form>
  );
}
