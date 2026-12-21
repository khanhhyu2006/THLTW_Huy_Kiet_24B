import Link from "next/link";
import { ArrowLeftIcon, ChevronRightIcon } from "@/components/admin/Icons";

/**
 * Đầu trang thống nhất cho các màn hình quản trị.
 * Hỗ trợ cả prop đơn giản (actionHref, actionLabel theo giáo trình) lẫn breadcrumbs, backHref, actions.
 */
export default function PageHeader({
  title,
  description,
  breadcrumbs = [],
  backHref,
  backLabel = "Quay lại",
  actionHref,
  actionLabel,
  actions,
}) {
  return (
    <div className="mb-6 space-y-2.5">
      {(breadcrumbs.length > 0 || backHref) && (
        <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
          {breadcrumbs.length > 0 ? (
            <nav aria-label="Đường dẫn" className="flex flex-wrap items-center gap-1">
              {breadcrumbs.map((crumb, idx) => {
                const isLast = idx === breadcrumbs.length - 1;
                return (
                  <span key={`${crumb.label}-${idx}`} className="inline-flex items-center gap-1">
                    {idx > 0 && <ChevronRightIcon className="h-3.5 w-3.5 text-slate-400" />}
                    {crumb.href && !isLast ? (
                      <Link
                        href={crumb.href}
                        className="font-medium text-slate-600 transition-colors hover:text-brand"
                      >
                        {crumb.label}
                      </Link>
                    ) : (
                      <span className={isLast ? "font-medium text-slate-900" : ""}>
                        {crumb.label}
                      </span>
                    )}
                  </span>
                );
              })}
            </nav>
          ) : (
            <span />
          )}

          {backHref && (
            <Link
              href={backHref}
              className="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 transition-colors hover:text-brand"
            >
              <ArrowLeftIcon className="h-3.5 w-3.5" />
              {backLabel}
            </Link>
          )}
        </div>
      )}

      <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div className="min-w-0">
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">{title}</h1>
          {description && (
            <p className="mt-1 max-w-2xl text-sm text-slate-600">{description}</p>
          )}
        </div>

        {(actions || (actionHref && actionLabel)) && (
          <div className="flex shrink-0 flex-wrap items-center gap-2">
            {actionHref && actionLabel && (
              <Link href={actionHref} className="btn">
                {actionLabel}
              </Link>
            )}
            {actions}
          </div>
        )}
      </div>
    </div>
  );
}
