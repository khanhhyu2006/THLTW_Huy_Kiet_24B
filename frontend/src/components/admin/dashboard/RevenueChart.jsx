"use client";

import { useState } from "react";
import { formatPrice } from "@/lib/format";

/**
 * Biểu đồ cột doanh thu tương tác bằng SVG chuẩn, hỗ trợ chọn bằng chuột và bàn phím.
 * Có chế độ chuyển giữa Doanh thu theo ngày và Doanh thu theo danh mục.
 */
export default function RevenueChart({ dailySeries, categorySeries }) {
  const [mode, setMode] = useState("daily");
  const [activeIndex, setActiveIndex] = useState(0);

  const series = mode === "daily" ? dailySeries : categorySeries;
  const safeIndex = Math.min(activeIndex, Math.max(0, series.length - 1));
  const selected = series[safeIndex];
  const maxVal = Math.max(...series.map((d) => d.revenue), 1);

  const ticks = [1, 0.75, 0.5, 0.25, 0];

  function formatCompactVnd(val) {
    if (val >= 1_000_000) {
      const m = val / 1_000_000;
      return `${Number.isInteger(m) ? m : m.toFixed(1)}tr`;
    }
    if (val >= 1_000) {
      return `${Math.round(val / 1_000)}k`;
    }
    return String(val);
  }

  return (
    <section aria-labelledby="revenue-chart-heading" className="admin-card p-5">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 id="revenue-chart-heading" className="text-base font-semibold text-slate-900">
            Biểu đồ doanh thu
          </h2>
          <p className="mt-0.5 text-xs text-slate-500">
            {mode === "daily"
              ? "Tổng hợp giá trị đơn hàng hợp lệ theo ngày đặt (không tính đơn đã hủy)."
              : "Doanh thu thực tế phân bổ theo nhóm danh mục sản phẩm."}
          </p>
        </div>

        <div
          role="tablist"
          aria-label="Chế độ xem biểu đồ"
          className="inline-flex rounded-lg border border-slate-200 bg-slate-100/80 p-0.5"
        >
          <button
            type="button"
            role="tab"
            aria-selected={mode === "daily"}
            onClick={() => {
              setMode("daily");
              setActiveIndex(0);
            }}
            className={`cursor-pointer rounded-md px-3 py-1 text-xs font-medium transition-colors ${
              mode === "daily"
                ? "bg-white text-slate-900 shadow-2xs"
                : "text-slate-600 hover:text-slate-900"
            }`}
          >
            Theo ngày
          </button>
          <button
            type="button"
            role="tab"
            aria-selected={mode === "category"}
            onClick={() => {
              setMode("category");
              setActiveIndex(0);
            }}
            className={`cursor-pointer rounded-md px-3 py-1 text-xs font-medium transition-colors ${
              mode === "category"
                ? "bg-white text-slate-900 shadow-2xs"
                : "text-slate-600 hover:text-slate-900"
            }`}
          >
            Theo danh mục
          </button>
        </div>
      </div>

      {/* Thanh thông số chi tiết của cột đang chọn (truy cập được cả bằng bàn phím) */}
      {selected && (
        <div
          aria-live="polite"
          className="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-slate-50 px-3.5 py-2.5 text-xs"
        >
          <div className="flex items-center gap-2">
            <span className="h-2.5 w-2.5 rounded-xs bg-brand" aria-hidden="true" />
            <span className="font-semibold text-slate-900">{selected.fullLabel}</span>
          </div>
          <div className="tabular-nums flex items-center gap-4">
            <span className="text-slate-600">
              Số lượng: <strong className="text-slate-900">{selected.count}</strong> {mode === "daily" ? "đơn" : "SP"}
            </span>
            <span className="text-slate-600">
              Doanh thu: <strong className="text-brand">{formatPrice(selected.revenue)}</strong>
            </span>
          </div>
        </div>
      )}

      {/* Biểu đồ cột có lưới ngang tinh giản */}
      <div className="mt-5">
        <div className="relative flex h-56 items-end gap-2 sm:gap-3">
          {/* Trục Y */}
          <div
            aria-hidden="true"
            className="tabular-nums flex h-full w-11 shrink-0 flex-col justify-between pb-6 text-right text-[11px] text-slate-400"
          >
            {ticks.map((ratio) => (
              <span key={ratio}>{formatCompactVnd(maxVal * ratio)}</span>
            ))}
          </div>

          {/* Vùng lưới và cột */}
          <div className="relative flex flex-1 flex-col justify-end self-stretch">
            {/* Đường lưới ngang */}
            <div
              aria-hidden="true"
              className="pointer-events-none absolute inset-x-0 top-0 bottom-6 flex flex-col justify-between"
            >
              {ticks.map((ratio) => (
                <div key={ratio} className="w-full border-t border-dashed border-slate-200" />
              ))}
            </div>

            {/* Các cột dữ liệu */}
            <div className="relative z-10 flex h-full items-end gap-2 pt-2 sm:gap-4">
              {series.map((item, idx) => {
                const pct = Math.max(4, Math.round((item.revenue / maxVal) * 100));
                const isSelected = idx === safeIndex;
                return (
                  <button
                    key={item.label}
                    type="button"
                    onMouseEnter={() => setActiveIndex(idx)}
                    onFocus={() => setActiveIndex(idx)}
                    onClick={() => setActiveIndex(idx)}
                    aria-label={`${item.fullLabel}: ${formatPrice(item.revenue)}, ${item.count} ${mode === "daily" ? "đơn hàng" : "sản phẩm"}`}
                    className="group flex h-full flex-1 cursor-pointer flex-col items-center justify-end focus:outline-none"
                  >
                    <div className="flex w-full flex-1 flex-col items-center justify-end pb-1">
                      <span
                        className={`tabular-nums mb-1 text-[11px] font-medium transition-colors ${
                          isSelected ? "text-brand" : "text-slate-500 group-hover:text-slate-900"
                        }`}
                      >
                        {formatCompactVnd(item.revenue)}
                      </span>
                      <div
                        style={{ height: `${pct}%` }}
                        className={`w-full max-w-12 rounded-t-md transition-colors duration-150 ${
                          isSelected
                            ? "bg-brand ring-2 ring-brand/25 ring-offset-1"
                            : "bg-blue-200 group-hover:bg-blue-400"
                        }`}
                      />
                    </div>
                    <span
                      className={`mt-1.5 max-w-full truncate text-xs ${
                        isSelected ? "font-semibold text-slate-900" : "text-slate-600"
                      }`}
                    >
                      {item.label}
                    </span>
                  </button>
                );
              })}
            </div>
          </div>
        </div>
      </div>

      {/* Bảng dữ liệu ẩn cho trình đọc màn hình */}
      <table className="sr-only">
        <caption>Bảng số liệu biểu đồ doanh thu</caption>
        <thead>
          <tr>
            <th>Nhóm</th>
            <th>Số lượng</th>
            <th>Doanh thu</th>
          </tr>
        </thead>
        <tbody>
          {series.map((item) => (
            <tr key={item.label}>
              <td>{item.fullLabel}</td>
              <td>{item.count}</td>
              <td>{formatPrice(item.revenue)}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </section>
  );
}
