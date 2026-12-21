import Link from "next/link";
import { ArrowRightIcon, TrendingDownIcon, TrendingUpIcon } from "@/components/admin/Icons";

const toneStyles = {
  default: {
    iconWrap: "bg-slate-100 text-slate-700",
    trendBg: "bg-slate-100 text-slate-700",
  },
  brand: {
    iconWrap: "bg-blue-50 text-blue-700",
    trendBg: "bg-blue-50 text-blue-700",
  },
  success: {
    iconWrap: "bg-emerald-50 text-emerald-700",
    trendBg: "bg-emerald-50 text-emerald-700",
  },
  warning: {
    iconWrap: "bg-amber-50 text-amber-700",
    trendBg: "bg-amber-50 text-amber-700",
  },
  danger: {
    iconWrap: "bg-red-50 text-red-700",
    trendBg: "bg-red-50 text-red-700",
  },
};

const changeColors = {
  up: "bg-emerald-50 text-emerald-700",
  down: "bg-red-50 text-red-700",
  neutral: "bg-slate-100 text-slate-700",
};

/**
 * Thẻ chỉ số thống kê dùng cho Dashboard và các trang quản lý Admin.
 * Hỗ trợ hiển thị nhãn, giá trị chính (tabular-nums), chú thích, xu hướng và liên kết drill-down.
 */
export default function StatCard({
  label,
  value,
  hint,
  icon: Icon,
  tone = "default",
  change,
  changeType = "neutral",
  href,
  hrefLabel = "Xem chi tiết",
}) {
  const palette = toneStyles[tone] ?? toneStyles.default;

  const content = (
    <div className="flex h-full flex-col justify-between gap-3">
      <div className="flex items-start justify-between gap-3">
        <div className="min-w-0">
          <p className="text-sm font-medium text-slate-600">{label}</p>
          <p className="tabular-nums mt-1.5 text-2xl font-semibold tracking-tight text-slate-900">
            {value}
          </p>
        </div>
        {Icon && (
          <span
            className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-lg ${palette.iconWrap}`}
          >
            <Icon className="h-5 w-5" />
          </span>
        )}
      </div>

      {(hint || change || href) && (
        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5 text-xs">
          <div className="flex flex-wrap items-center gap-2">
            {change && (
              <span
                className={`tabular-nums inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 font-medium ${changeColors[changeType] ?? changeColors.neutral}`}
              >
                {changeType === "up" && <TrendingUpIcon className="h-3.5 w-3.5" />}
                {changeType === "down" && <TrendingDownIcon className="h-3.5 w-3.5" />}
                {change}
              </span>
            )}
            {hint && <span className="text-slate-500">{hint}</span>}
          </div>

          {href && (
            <span className="inline-flex items-center gap-1 font-medium text-brand transition-colors group-hover:text-brand-hover">
              {hrefLabel}
              <ArrowRightIcon className="h-3.5 w-3.5" />
            </span>
          )}
        </div>
      )}
    </div>
  );

  if (href) {
    return (
      <Link
        href={href}
        className="admin-card group block p-4 transition-colors duration-150 hover:border-slate-300 hover:bg-slate-50/40"
      >
        {content}
      </Link>
    );
  }

  return <div className="admin-card p-4">{content}</div>;
}
