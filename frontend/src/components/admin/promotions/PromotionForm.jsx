"use client";

import Link from "next/link";
import { useState } from "react";
import {
  AlertCircleIcon,
  CheckCircleIcon,
  TicketIcon,
} from "@/components/admin/Icons";
import Field from "@/components/ui/Field";
import { formatDate, formatPrice } from "@/lib/format";

function toDatetimeLocal(mysqlDatetime) {
  if (!mysqlDatetime) return "";
  return mysqlDatetime.replace(" ", "T").slice(0, 16);
}

export default function PromotionForm({
  initialVoucher = null,
  mode = "create",
  usages = [],
}) {
  const isEdit = mode === "edit";

  const [form, setForm] = useState({
    code: initialVoucher?.code ?? "",
    name: initialVoucher?.name ?? "",
    description: initialVoucher?.description ?? "",
    discount_type: initialVoucher?.discount_type ?? "percent",
    discount_value: initialVoucher ? String(initialVoucher.discount_value) : "10",
    max_discount:
      initialVoucher?.max_discount != null ? String(initialVoucher.max_discount) : "",
    min_order_value: initialVoucher ? String(initialVoucher.min_order_value) : "0",
    usage_limit:
      initialVoucher?.usage_limit != null ? String(initialVoucher.usage_limit) : "100",
    per_user_limit: initialVoucher ? String(initialVoucher.per_user_limit) : "1",
    start_date: initialVoucher
      ? toDatetimeLocal(initialVoucher.start_date)
      : "2026-12-21T00:00",
    end_date: initialVoucher
      ? toDatetimeLocal(initialVoucher.end_date)
      : "2027-01-31T23:59",
    is_active: initialVoucher ? String(initialVoucher.is_active) : "1",
  });

  const [errors, setErrors] = useState({});
  const [saved, setSaved] = useState(false);

  function updateField(key, value) {
    setForm((prev) => ({ ...prev, [key]: value }));
    setSaved(false);
    if (errors[key]) setErrors((prev) => ({ ...prev, [key]: "" }));
  }

  function generateSampleCode() {
    const num = Math.floor(100 + Math.random() * 900);
    updateField("code", `AURA${num}`);
  }

  function validate() {
    const next = {};
    const code = form.code.trim().toUpperCase();
    if (!code) {
      next.code = "Vui lòng nhập mã khuyến mãi.";
    } else if (!/^[A-Z0-9_-]{3,50}$/.test(code)) {
      next.code = "Mã chỉ gồm chữ in hoa, số, gạch ngang hoặc gạch dưới (3–50 ký tự).";
    }

    if (!form.name.trim()) {
      next.name = "Vui lòng nhập tên chương trình khuyến mãi.";
    }

    const val = Number(form.discount_value);
    if (!form.discount_value || Number.isNaN(val) || val <= 0) {
      next.discount_value = "Giá trị giảm phải lớn hơn 0.";
    } else if (form.discount_type === "percent" && val > 100) {
      next.discount_value = "Mức giảm theo phần trăm không được vượt quá 100%.";
    }

    if (form.min_order_value !== "" && Number(form.min_order_value) < 0) {
      next.min_order_value = "Giá trị đơn tối thiểu không được âm.";
    }

    if (!form.start_date) {
      next.start_date = "Vui lòng chọn thời gian bắt đầu.";
    }
    if (!form.end_date) {
      next.end_date = "Vui lòng chọn thời gian kết thúc.";
    } else if (form.start_date && form.end_date <= form.start_date) {
      next.end_date = "Thời gian kết thúc phải sau thời gian bắt đầu.";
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

  const previewDiscount =
    form.discount_type === "percent"
      ? `Giảm ${Number(form.discount_value) || 0}%`
      : `Giảm ${formatPrice(Number(form.discount_value) || 0)}`;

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
            Vui lòng sửa {errorEntries.length} lỗi sau trước khi lưu:
          </div>
          <ul className="mt-2 list-disc space-y-1 pl-5 text-xs">
            {errorEntries.map(([field, msg]) => (
              <li key={field}>
                <a href={`#voucher-${field}`} className="underline">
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
              ? `Đã lưu thay đổi mã khuyến mãi "${form.code.toUpperCase()}" (dữ liệu mô phỏng).`
              : `Đã tạo mã khuyến mãi "${form.code.toUpperCase()}" (dữ liệu mô phỏng).`}
          </div>
          <Link href="/admin/promotions" className="text-xs font-semibold text-emerald-800 underline">
            Về danh sách khuyến mãi
          </Link>
        </div>
      )}

      <div className="grid gap-6 xl:grid-cols-12">
        {/* Cột biểu mẫu (8 cột) */}
        <div className="min-w-0 space-y-6 xl:col-span-8">
          <section className="admin-card p-5 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">Thông tin mã khuyến mãi</h2>
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <Field
                label="Mã voucher (code)"
                htmlFor="voucher-code"
                required
                hint="Tự động viết hoa, không chứa dấu cách."
                error={errors.code}
              >
                <div className="flex gap-2">
                  <input
                    id="voucher-code"
                    name="code"
                    type="text"
                    maxLength={50}
                    placeholder="VD: SUMMER2026"
                    value={form.code}
                    onChange={(e) => updateField("code", e.target.value.toUpperCase())}
                    className={`input font-mono uppercase ${errors.code ? "input-error" : ""}`}
                  />
                  <button
                    type="button"
                    onClick={generateSampleCode}
                    className="btn-outline shrink-0 px-3 text-xs"
                  >
                    Tạo mã
                  </button>
                </div>
              </Field>

              <Field label="Tên chương trình (name)" htmlFor="voucher-name" required error={errors.name}>
                <input
                  id="voucher-name"
                  name="name"
                  type="text"
                  maxLength={150}
                  placeholder="Ưu đãi thành viên mới 10%"
                  value={form.name}
                  onChange={(e) => updateField("name", e.target.value)}
                  className={`input ${errors.name ? "input-error" : ""}`}
                />
              </Field>

              <div className="sm:col-span-2">
                <Field label="Mô tả ngắn (description)" htmlFor="voucher-description">
                  <textarea
                    id="voucher-description"
                    name="description"
                    rows={3}
                    placeholder="Điều kiện áp dụng hiển thị cho khách hàng tại trang thanh toán..."
                    value={form.description}
                    onChange={(e) => updateField("description", e.target.value)}
                    className="input"
                  />
                </Field>
              </div>
            </div>
          </section>

          <section className="admin-card p-5 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">Quy tắc giảm giá & Giới hạn</h2>
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <Field label="Loại giảm giá (discount_type)" htmlFor="voucher-discount_type" required>
                <select
                  id="voucher-discount_type"
                  value={form.discount_type}
                  onChange={(e) => updateField("discount_type", e.target.value)}
                  className="input"
                >
                  <option value="percent">Giảm theo phần trăm (%)</option>
                  <option value="fixed">Giảm số tiền cố định (VNĐ)</option>
                </select>
              </Field>

              <Field
                label={
                  form.discount_type === "percent"
                    ? "Mức giảm (%)"
                    : "Số tiền giảm (VNĐ)"
                }
                htmlFor="voucher-discount_value"
                required
                error={errors.discount_value}
              >
                <input
                  id="voucher-discount_value"
                  type="number"
                  min={1}
                  max={form.discount_type === "percent" ? 100 : undefined}
                  value={form.discount_value}
                  onChange={(e) => updateField("discount_value", e.target.value)}
                  className={`input tabular-nums ${errors.discount_value ? "input-error" : ""}`}
                />
              </Field>

              <Field
                label="Mức giảm tối đa (max_discount)"
                htmlFor="voucher-max_discount"
                hint={
                  form.discount_type === "percent"
                    ? "Để trống nếu không giới hạn mức giảm tối đa."
                    : "Không bắt buộc với mã giảm tiền cố định."
                }
              >
                <input
                  id="voucher-max_discount"
                  type="number"
                  min={0}
                  placeholder="VD: 200000"
                  value={form.max_discount}
                  onChange={(e) => updateField("max_discount", e.target.value)}
                  className="input tabular-nums"
                />
              </Field>

              <Field
                label="Giá trị đơn tối thiểu (min_order_value)"
                htmlFor="voucher-min_order_value"
                error={errors.min_order_value}
              >
                <input
                  id="voucher-min_order_value"
                  type="number"
                  min={0}
                  value={form.min_order_value}
                  onChange={(e) => updateField("min_order_value", e.target.value)}
                  className={`input tabular-nums ${errors.min_order_value ? "input-error" : ""}`}
                />
              </Field>

              <Field
                label="Tổng lượt sử dụng tối đa (usage_limit)"
                htmlFor="voucher-usage_limit"
                hint="Để trống nếu không giới hạn số lượt."
              >
                <input
                  id="voucher-usage_limit"
                  type="number"
                  min={1}
                  placeholder="VD: 100"
                  value={form.usage_limit}
                  onChange={(e) => updateField("usage_limit", e.target.value)}
                  className="input tabular-nums"
                />
              </Field>

              <Field
                label="Giới hạn mỗi khách hàng (per_user_limit)"
                htmlFor="voucher-per_user_limit"
              >
                <input
                  id="voucher-per_user_limit"
                  type="number"
                  min={1}
                  value={form.per_user_limit}
                  onChange={(e) => updateField("per_user_limit", e.target.value)}
                  className="input tabular-nums"
                />
              </Field>
            </div>
          </section>

          <section className="admin-card p-5 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">Thời gian hiệu lực</h2>
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <Field label="Bắt đầu (start_date)" htmlFor="voucher-start_date" required error={errors.start_date}>
                <input
                  id="voucher-start_date"
                  type="datetime-local"
                  value={form.start_date}
                  onChange={(e) => updateField("start_date", e.target.value)}
                  className={`input tabular-nums ${errors.start_date ? "input-error" : ""}`}
                />
              </Field>

              <Field label="Kết thúc (end_date)" htmlFor="voucher-end_date" required error={errors.end_date}>
                <input
                  id="voucher-end_date"
                  type="datetime-local"
                  value={form.end_date}
                  onChange={(e) => updateField("end_date", e.target.value)}
                  className={`input tabular-nums ${errors.end_date ? "input-error" : ""}`}
                />
              </Field>
            </div>
          </section>
        </div>

        {/* Cột xem trước & xuất bản (4 cột) */}
        <div className="min-w-0 space-y-6 xl:col-span-4">
          <section className="admin-card p-5">
            <h2 className="text-base font-semibold text-slate-900">Xem trước thẻ mã</h2>
            <div className="mt-4 rounded-xl border border-dashed border-blue-300 bg-blue-50/50 p-4">
              <div className="flex items-center justify-between gap-2">
                <span className="inline-flex items-center gap-1.5 font-mono text-sm font-bold text-brand">
                  <TicketIcon className="h-4 w-4" />
                  {form.code.trim() || "MÃ VOUCHER"}
                </span>
                <span className="rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold text-slate-700 ring-1 ring-slate-200">
                  {form.is_active === "1" ? "Kích hoạt" : "Tạm dừng"}
                </span>
              </div>
              <p className="mt-2 text-lg font-bold text-slate-900">{previewDiscount}</p>
              <p className="mt-0.5 text-xs font-medium text-slate-700">
                {form.name.trim() || "Tên chương trình khuyến mãi"}
              </p>
              <p className="tabular-nums mt-2 text-xs text-slate-600">
                Đơn tối thiểu {formatPrice(Number(form.min_order_value) || 0)}
                {form.discount_type === "percent" && Number(form.max_discount) > 0
                  ? ` · Tối đa ${formatPrice(Number(form.max_discount))}`
                  : ""}
              </p>
            </div>

            <div className="mt-5">
              <Field label="Trạng thái kích hoạt (is_active)" htmlFor="voucher-is_active">
                <select
                  id="voucher-is_active"
                  value={form.is_active}
                  onChange={(e) => updateField("is_active", e.target.value)}
                  className="input"
                >
                  <option value="1">Kích hoạt áp dụng (1)</option>
                  <option value="0">Tạm dừng (0)</option>
                </select>
              </Field>
            </div>

            <div className="mt-6 flex flex-col gap-2 border-t border-slate-100 pt-5">
              <button type="submit" className="btn w-full">
                {isEdit ? "Lưu thay đổi voucher" : "Tạo mã khuyến mãi"}
              </button>
              <Link href="/admin/promotions" className="btn-outline w-full">
                Hủy và quay lại
              </Link>
            </div>
          </section>

          {isEdit && (
            <section className="admin-card p-5">
              <h2 className="text-base font-semibold text-slate-900">
                Lịch sử áp dụng ({usages.length})
              </h2>
              {usages.length === 0 ? (
                <p className="mt-3 text-xs text-slate-500">
                  Chưa có đơn hàng nào sử dụng mã này.
                </p>
              ) : (
                <ul className="mt-3 divide-y divide-slate-100 text-xs">
                  {usages.map((u) => (
                    <li key={u.id} className="flex items-center justify-between gap-2 py-2.5">
                      <div>
                        <Link
                          href={`/admin/orders/${u.order_id}`}
                          className="font-semibold text-brand hover:underline"
                        >
                          {u.order_code}
                        </Link>
                        <p className="text-slate-500">{u.user_name}</p>
                      </div>
                      <div className="tabular-nums text-right">
                        <p className="font-semibold text-emerald-700">
                          -{formatPrice(u.discount_amount)}
                        </p>
                        <p className="text-slate-400">{formatDate(u.used_at)}</p>
                      </div>
                    </li>
                  ))}
                </ul>
              )}
            </section>
          )}
        </div>
      </div>
    </form>
  );
}
