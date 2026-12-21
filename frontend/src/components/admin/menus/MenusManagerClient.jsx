"use client";

import Link from "next/link";
import { useState } from "react";
import {
  ChevronDownIcon,
  ChevronUpIcon,
  ExternalLinkIcon,
  PencilIcon,
  PlusIcon,
  TrashIcon,
} from "@/components/admin/Icons";
import StatusBadge from "@/components/admin/StatusBadge";
import Table from "@/components/admin/Table";
import { settings } from "@/data/mock";

const POSITIONS = [
  { key: "header", label: "Menu đầu trang (Header)", desc: "Hiển thị trên thanh điều hướng chính ở đầu website." },
  { key: "footer", label: "Menu chân trang (Footer)", desc: "Hiển thị ở khu vực liên kết hỗ trợ và chính sách cuối trang." },
];

export default function MenusManagerClient({ initialMenus, initialPosition = "header" }) {
  const [items, setItems] = useState(initialMenus);
  const [confirmDeleteId, setConfirmDeleteId] = useState(null);
  const [notice, setNotice] = useState("");

  const activePosition = initialPosition === "footer" ? "footer" : "header";

  const scoped = items
    .filter((m) => m.position === activePosition)
    .sort((a, b) => a.sort_order - b.sort_order || a.id - b.id);

  const countByPos = (pos) => items.filter((m) => m.position === pos).length;

  function moveItem(id, direction) {
    const idx = scoped.findIndex((m) => m.id === id);
    const swapIdx = direction === "up" ? idx - 1 : idx + 1;
    if (idx < 0 || swapIdx < 0 || swapIdx >= scoped.length) return;

    const current = scoped[idx];
    const target = scoped[swapIdx];

    setItems((prev) =>
      prev.map((m) => {
        if (m.id === current.id) return { ...m, sort_order: target.sort_order };
        if (m.id === target.id) return { ...m, sort_order: current.sort_order };
        return m;
      })
    );
    setNotice(`Đã cập nhật thứ tự hiển thị mục "${current.name}" (dữ liệu mô phỏng).`);
  }

  function toggleStatus(id) {
    setItems((prev) =>
      prev.map((m) =>
        m.id === id ? { ...m, is_active: m.is_active === 1 ? 0 : 1 } : m
      )
    );
    setNotice("Đã cập nhật trạng thái hiển thị menu (dữ liệu mô phỏng).");
  }

  function handleDelete(id) {
    const target = items.find((m) => m.id === id);
    setItems((prev) => prev.filter((m) => m.id !== id));
    setConfirmDeleteId(null);
    if (target) {
      setNotice(`Đã xóa mục menu "${target.name}" (dữ liệu mô phỏng).`);
    }
  }

  const activePreviewItems = scoped.filter((m) => m.is_active === 1);
  const currentPosInfo = POSITIONS.find((p) => p.key === activePosition);

  return (
    <div className="space-y-6">
      {/* Tab vị trí menu */}
      <nav
        aria-label="Vị trí hiển thị menu"
        className="flex flex-wrap gap-2 border-b border-slate-200 pb-px"
      >
        {POSITIONS.map((pos) => {
          const isCurrent = activePosition === pos.key;
          return (
            <Link
              key={pos.key}
              href={`/admin/menus?position=${pos.key}`}
              aria-current={isCurrent ? "page" : undefined}
              className={`inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition-colors ${
                isCurrent
                  ? "border-brand text-brand"
                  : "border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900"
              }`}
            >
              <span>{pos.label}</span>
              <span
                className={`tabular-nums rounded-full px-1.5 py-0.5 text-[11px] font-semibold ${
                  isCurrent ? "bg-blue-50 text-brand" : "bg-slate-100 text-slate-600"
                }`}
              >
                {countByPos(pos.key)}
              </span>
            </Link>
          );
        })}
      </nav>

      {/* Xem trước trực quan thanh điều hướng */}
      <section aria-label="Xem trước thanh menu" className="admin-card p-4 sm:p-5">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 className="text-sm font-semibold text-slate-900">
              Xem trước trực tiếp — {currentPosInfo?.label}
            </h2>
            <p className="mt-0.5 text-xs text-slate-500">{currentPosInfo?.desc}</p>
          </div>
          <Link
            href={`/admin/menus/create?position=${activePosition}`}
            className="btn-outline px-3 py-1.5 text-xs"
          >
            <PlusIcon className="h-3.5 w-3.5" />
            Thêm vào {activePosition === "header" ? "Header" : "Footer"}
          </Link>
        </div>

        <div
          className={`mt-4 flex flex-wrap items-center gap-x-6 gap-y-2 rounded-lg border px-4 py-3 text-sm ${
            activePosition === "header"
              ? "border-slate-200 bg-white text-slate-800"
              : "border-slate-800 bg-slate-950 text-slate-200"
          }`}
        >
          <span
            className={`text-xs font-bold tracking-tight ${
              activePosition === "header" ? "text-slate-900" : "text-white"
            }`}
          >
            {settings.site_name}
          </span>
          <span
            aria-hidden="true"
            className={`h-4 w-px ${
              activePosition === "header" ? "bg-slate-200" : "bg-slate-700"
            }`}
          />
          {activePreviewItems.length === 0 ? (
            <span className="text-xs italic opacity-70">Chưa có mục menu nào đang bật hiển thị.</span>
          ) : (
            activePreviewItems.map((m) => (
              <span key={m.id} className="text-xs font-medium">
                {m.name}
              </span>
            ))
          )}
        </div>
      </section>

      {notice && (
        <div
          role="status"
          className="flex items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800"
        >
          <span>{notice}</span>
          <button
            type="button"
            onClick={() => setNotice("")}
            className="text-emerald-700 underline"
          >
            Đóng
          </button>
        </div>
      )}

      {/* Bảng quản lý mục menu */}
      <Table
        caption={`Danh sách menu vị trí ${activePosition}`}
        headers={[
          "Thứ tự",
          "Tên mục menu",
          "Đường dẫn (URL)",
          "Menu cha",
          "Trạng thái",
          { label: "Thao tác", className: "text-right" },
        ]}
      >
        {scoped.length === 0 ? (
          <tr>
            <td colSpan={6} className="py-12 text-center">
              <p className="text-sm font-medium text-slate-900">
                Vị trí này chưa có mục điều hướng nào.
              </p>
              <Link
                href={`/admin/menus/create?position=${activePosition}`}
                className="btn mt-4 text-xs"
              >
                <PlusIcon className="h-4 w-4" />
                Thêm mục menu đầu tiên
              </Link>
            </td>
          </tr>
        ) : (
          scoped.map((item, idx) => {
            const parent = item.parent_id
              ? items.find((m) => m.id === item.parent_id)
              : null;
            const isDeleting = confirmDeleteId === item.id;

            return (
              <tr key={item.id}>
                <td>
                  <div className="flex items-center gap-1.5">
                    <span className="tabular-nums inline-flex h-7 w-7 items-center justify-center rounded-md bg-slate-100 text-xs font-semibold text-slate-700">
                      {item.sort_order}
                    </span>
                    <div className="flex items-center">
                      <button
                        type="button"
                        disabled={idx === 0}
                        onClick={() => moveItem(item.id, "up")}
                        aria-label={`Đưa "${item.name}" lên trên`}
                        className="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded text-slate-500 hover:bg-slate-100 hover:text-slate-900 disabled:cursor-not-allowed disabled:opacity-30"
                      >
                        <ChevronUpIcon className="h-4 w-4" />
                      </button>
                      <button
                        type="button"
                        disabled={idx === scoped.length - 1}
                        onClick={() => moveItem(item.id, "down")}
                        aria-label={`Đưa "${item.name}" xuống dưới`}
                        className="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded text-slate-500 hover:bg-slate-100 hover:text-slate-900 disabled:cursor-not-allowed disabled:opacity-30"
                      >
                        <ChevronDownIcon className="h-4 w-4" />
                      </button>
                    </div>
                  </div>
                </td>

                <td className="font-semibold text-slate-900">
                  {parent && <span className="mr-1.5 text-slate-400">↳</span>}
                  {item.name}
                </td>

                <td>
                  <span className="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-700">
                    {item.url}
                    <ExternalLinkIcon className="h-3 w-3 text-slate-400" />
                  </span>
                </td>

                <td className="text-xs text-slate-600">
                  {parent ? parent.name : "Cấp gốc"}
                </td>

                <td>
                  <StatusBadge status={item.is_active} />
                </td>

                <td>
                  {isDeleting ? (
                    <div className="flex items-center justify-end gap-1.5">
                      <button
                        type="button"
                        onClick={() => handleDelete(item.id)}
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
                      <button
                        type="button"
                        onClick={() => toggleStatus(item.id)}
                        className="btn-ghost text-xs text-slate-600"
                      >
                        {item.is_active === 1 ? "Ẩn" : "Hiện"}
                      </button>
                      <Link
                        href={`/admin/menus/${item.id}/edit`}
                        aria-label={`Chỉnh sửa menu ${item.name}`}
                        className="btn-ghost text-xs text-brand hover:bg-blue-50 hover:text-brand-hover"
                      >
                        <PencilIcon className="h-3.5 w-3.5" />
                        Sửa
                      </Link>
                      <button
                        type="button"
                        onClick={() => setConfirmDeleteId(item.id)}
                        aria-label={`Xóa menu ${item.name}`}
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
