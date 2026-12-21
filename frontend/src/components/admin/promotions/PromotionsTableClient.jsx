"use client";

import Link from "next/link";
import { useState } from "react";
import {
  CheckIcon,
  CopyIcon,
  PencilIcon,
  TrashIcon,
} from "@/components/admin/Icons";
import StatusBadge from "@/components/admin/StatusBadge";
import Table from "@/components/admin/Table";
import { formatPrice } from "@/lib/format";

function getVoucherState(v, nowMs) {
  const start = new Date(v.start_date.replace(" ", "T")).getTime();
  const end = new Date(v.end_date.replace(" ", "T")).getTime();
  if (end < nowMs) return "expired";
  if (v.is_active !== 1) return "paused";
  if (start > nowMs) return "scheduled";
  return "active";
}

function formatShortRange(startStr, endStr) {
  const fmt = (s) => {
    const d = new Date(s.replace(" ", "T"));
    return d.toLocaleDateString("vi-VN", {
      day: "2-digit",
      month: "2-digit",
      year: "numeric",
    });
  };
  return `${fmt(startStr)} — ${fmt(endStr)}`;
}

export default function PromotionsTableClient({ initialVouchers, referenceTimestamp }) {
  const [list, setList] = useState(initialVouchers);
  const [copiedId, setCopiedId] = useState(null);
  const [confirmDeleteId, setConfirmDeleteId] = useState(null);
  const [notice, setNotice] = useState("");

  function handleCopy(voucher) {
    if (navigator?.clipboard?.writeText) {
      navigator.clipboard.writeText(voucher.code).catch(() => {});
    }
    setCopiedId(voucher.id);
    setTimeout(() => setCopiedId((prev) => (prev === voucher.id ? null : prev)), 1500);
  }

  function handleToggleActive(id) {
    setList((prev) =>
      prev.map((v) =>
        v.id === id ? { ...v, is_active: v.is_active === 1 ? 0 : 1 } : v
      )
    );
    setNotice("Đã cập nhật trạng thái mã khuyến mãi (dữ liệu mô phỏng).");
  }

  function handleDelete(id) {
    const target = list.find((v) => v.id === id);
    setList((prev) => prev.filter((v) => v.id !== id));
    setConfirmDeleteId(null);
    if (target) {
      setNotice(`Đã xóa mã "${target.code}" khỏi danh sách hiển thị (dữ liệu mô phỏng).`);
    }
  }

  return (
    <div className="space-y-3">
      {notice && (
        <div
          role="status"
          className="flex items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800"
        >
          <span>{notice}</span>
          <button
            type="button"
            onClick={() => setNotice("")}
            className="text-emerald-700 underline hover:text-emerald-950"
          >
            Đóng
          </button>
        </div>
      )}

      <Table
        caption="Danh sách mã khuyến mãi (vouchers)"
        headers={[
          "Mã & Chương trình",
          "Mức giảm & Điều kiện",
          "Lượt sử dụng",
          "Hiệu lực",
          "Trạng thái",
          { label: "Thao tác", className: "text-right" },
        ]}
      >
        {list.length === 0 ? (
          <tr>
            <td colSpan={6} className="py-12 text-center">
              <p className="text-sm font-medium text-slate-900">
                Không có mã khuyến mãi nào phù hợp.
              </p>
              <p className="mt-1 text-xs text-slate-500">
                Tạo chương trình ưu đãi mới hoặc thay đổi điều kiện lọc.
              </p>
              <Link href="/admin/promotions/create" className="btn mt-4 text-xs">
                Tạo mã khuyến mãi
              </Link>
            </td>
          </tr>
        ) : (
          list.map((voucher) => {
            const state = getVoucherState(voucher, referenceTimestamp);
            const usagePct =
              voucher.usage_limit && voucher.usage_limit > 0
                ? Math.min(100, Math.round((voucher.used_count / voucher.usage_limit) * 100))
                : 0;
            const isDeleting = confirmDeleteId === voucher.id;

            return (
              <tr key={voucher.id}>
                <td>
                  <div className="flex items-center gap-2">
                    <span className="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-xs font-bold tracking-wide text-slate-900">
                      {voucher.code}
                    </span>
                    <button
                      type="button"
                      onClick={() => handleCopy(voucher)}
                      aria-label={`Sao chép mã ${voucher.code}`}
                      className="inline-flex h-6 w-6 cursor-pointer items-center justify-center rounded text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                    >
                      {copiedId === voucher.id ? (
                        <CheckIcon className="h-3.5 w-3.5 text-emerald-600" />
                      ) : (
                        <CopyIcon className="h-3.5 w-3.5" />
                      )}
                    </button>
                  </div>
                  <p className="mt-1 font-medium text-slate-900">
                    {voucher.name ?? "Chưa đặt tên chương trình"}
                  </p>
                </td>

                <td>
                  <p className="tabular-nums font-semibold text-slate-900">
                    {voucher.discount_type === "percent"
                      ? `Giảm ${voucher.discount_value}%`
                      : `Giảm ${formatPrice(voucher.discount_value)}`}
                    {voucher.discount_type === "percent" && voucher.max_discount ? (
                      <span className="font-normal text-slate-500">
                        {" "}
                        (tối đa {formatPrice(voucher.max_discount)})
                      </span>
                    ) : null}
                  </p>
                  <p className="tabular-nums mt-0.5 text-xs text-slate-500">
                    Đơn tối thiểu {formatPrice(voucher.min_order_value)} · {voucher.per_user_limit} lượt/khách
                  </p>
                </td>

                <td>
                  <div className="w-36 space-y-1.5">
                    <div className="tabular-nums flex items-center justify-between text-xs">
                      <span className="font-semibold text-slate-900">
                        {voucher.used_count}
                        {voucher.usage_limit ? ` / ${voucher.usage_limit}` : " lượt"}
                      </span>
                      {voucher.usage_limit && (
                        <span className="text-slate-500">{usagePct}%</span>
                      )}
                    </div>
                    {voucher.usage_limit && (
                      <div className="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div
                          style={{ width: `${usagePct}%` }}
                          className="h-full rounded-full bg-brand"
                        />
                      </div>
                    )}
                  </div>
                </td>

                <td className="tabular-nums whitespace-nowrap text-xs text-slate-600">
                  {formatShortRange(voucher.start_date, voucher.end_date)}
                </td>

                <td>
                  <StatusBadge status={state} type="voucher" />
                </td>

                <td>
                  {isDeleting ? (
                    <div className="flex items-center justify-end gap-1.5">
                      <button
                        type="button"
                        onClick={() => handleDelete(voucher.id)}
                        className="btn-danger px-2.5 py-1 text-xs"
                      >
                        Xóa
                      </button>
                      <button
                        type="button"
                        onClick={() => setConfirmDeleteId(null)}
                        className="btn-outline px-2.5 py-1 text-xs"
                      >
                        Hủy
                      </button>
                    </div>
                  ) : (
                    <div className="flex items-center justify-end gap-1">
                      {state !== "expired" && (
                        <button
                          type="button"
                          onClick={() => handleToggleActive(voucher.id)}
                          className="btn-ghost text-xs text-slate-600"
                        >
                          {voucher.is_active === 1 ? "Tạm dừng" : "Bật lại"}
                        </button>
                      )}
                      <Link
                        href={`/admin/promotions/${voucher.id}/edit`}
                        aria-label={`Chỉnh sửa mã ${voucher.code}`}
                        className="btn-ghost text-xs text-brand hover:bg-blue-50 hover:text-brand-hover"
                      >
                        <PencilIcon className="h-3.5 w-3.5" />
                        Sửa
                      </Link>
                      <button
                        type="button"
                        onClick={() => setConfirmDeleteId(voucher.id)}
                        aria-label={`Xóa mã ${voucher.code}`}
                        className="btn-ghost text-xs text-red-600 hover:bg-red-50 hover:text-red-700"
                      >
                        <TrashIcon className="h-3.5 w-3.5" />
                      </button>
                    </div>
                  )}
                </td>
              </tr>
            );
          })
        )}
      </Table>
    </div>
  );
}
