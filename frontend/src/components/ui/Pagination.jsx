import Link from "next/link";
import { ChevronLeftIcon, ChevronRightIcon } from "@/components/admin/Icons";

// meta: { current_page, last_page, per_page?, total? }
// query: các tham số lọc hiện tại cần giữ lại
export default function Pagination({ meta, basePath, query = {} }) {
  const { current_page, last_page, per_page, total } = meta;

  const hrefFor = (page) => {
    const params = new URLSearchParams();
    Object.entries(query).forEach(([key, val]) => {
      if (val !== undefined && val !== null && val !== "") {
        params.set(key, String(val));
      }
    });
    params.set("page", String(page));
    return `${basePath}?${params.toString()}`;
  };

  const hasSummary = typeof total === "number" && typeof per_page === "number";
  const from = hasSummary && total > 0 ? (current_page - 1) * per_page + 1 : 0;
  const to = hasSummary ? Math.min(current_page * per_page, total) : 0;

  if (last_page <= 1 && !hasSummary) return null;

  const pages = Array.from({ length: last_page }, (_, i) => i + 1);
  const btnBase =
    "inline-flex h-9 min-w-9 items-center justify-center rounded-lg border px-2.5 text-sm font-medium transition-colors duration-150 tabular-nums";

  return (
    <div className="mt-4 flex flex-col items-center justify-between gap-3 sm:flex-row">
      {hasSummary ? (
        <p className="tabular-nums text-xs text-slate-600">
          Hiển thị <span className="font-semibold text-slate-900">{from}–{to}</span> trên tổng{" "}
          <span className="font-semibold text-slate-900">{total}</span> kết quả
        </p>
      ) : (
        <span />
      )}

      {last_page > 1 && (
        <nav aria-label="Phân trang" className="flex items-center gap-1.5">
          {current_page > 1 ? (
            <Link
              href={hrefFor(current_page - 1)}
              aria-label="Trang trước"
              className={`${btnBase} border-slate-200 bg-white text-slate-700 hover:bg-slate-50`}
            >
              <ChevronLeftIcon className="h-4 w-4" />
            </Link>
          ) : (
            <span
              aria-disabled="true"
              className={`${btnBase} cursor-not-allowed border-slate-200 bg-slate-50 text-slate-300`}
            >
              <ChevronLeftIcon className="h-4 w-4" />
            </span>
          )}

          {pages.map((p) => (
            <Link
              key={p}
              href={hrefFor(p)}
              aria-current={p === current_page ? "page" : undefined}
              className={`${btnBase} ${
                p === current_page
                  ? "border-brand bg-brand text-white"
                  : "border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
              }`}
            >
              {p}
            </Link>
          ))}

          {current_page < last_page ? (
            <Link
              href={hrefFor(current_page + 1)}
              aria-label="Trang sau"
              className={`${btnBase} border-slate-200 bg-white text-slate-700 hover:bg-slate-50`}
            >
              <ChevronRightIcon className="h-4 w-4" />
            </Link>
          ) : (
            <span
              aria-disabled="true"
              className={`${btnBase} cursor-not-allowed border-slate-200 bg-slate-50 text-slate-300`}
            >
              <ChevronRightIcon className="h-4 w-4" />
            </span>
          )}
        </nav>
      )}
    </div>
  );
}
