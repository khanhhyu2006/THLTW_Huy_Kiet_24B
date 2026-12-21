"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { MenuBarsIcon } from "@/components/admin/Icons";
import { getAdminSectionTitle } from "@/components/admin/Sidebar";
import { orders, users } from "@/data/mock";

const pendingOrdersCount = orders.filter((o) => o.order_status === "pending").length;
const currentAdmin = users.find((u) => u.role === "admin") ?? users[0];
const adminInitials = (currentAdmin?.name ?? "AD")
  .split(" ")
  .filter(Boolean)
  .slice(-2)
  .map((part) => part[0]?.toUpperCase() ?? "")
  .join("");

export default function Topbar({ onOpenMenu, menuOpen = false }) {
  const pathname = usePathname();
  const sectionTitle = getAdminSectionTitle(pathname);

  return (
    <header className="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-4 border-b border-slate-200 bg-white/95 px-4 backdrop-blur-xs sm:px-6">
      <div className="flex min-w-0 items-center gap-3">
        {onOpenMenu && (
          <button
            type="button"
            onClick={onOpenMenu}
            aria-label="Mở menu điều hướng"
            aria-expanded={menuOpen}
            className="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 lg:hidden"
          >
            <MenuBarsIcon className="h-5 w-5" />
          </button>
        )}
        <span className="truncate text-sm font-semibold text-slate-900">
          {sectionTitle}
        </span>
      </div>

      <div className="flex items-center gap-2 sm:gap-3">
        {pendingOrdersCount > 0 && (
          <Link
            href="/admin/orders?status=pending"
            className="hidden items-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-medium text-amber-800 transition-colors hover:bg-amber-100 sm:inline-flex"
          >
            <span className="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true" />
            <span className="tabular-nums">{pendingOrdersCount} đơn chờ xác nhận</span>
          </Link>
        )}

        <Link
          href={`/admin/users/${currentAdmin?.id ?? 1}`}
          className="flex items-center gap-2.5 rounded-lg px-2 py-1 transition-colors hover:bg-slate-100"
        >
          <span className="flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-xs font-semibold text-white">
            {adminInitials}
          </span>
          <div className="hidden text-left leading-tight sm:block">
            <p className="text-xs font-semibold text-slate-900">
              {currentAdmin?.name ?? "Quản trị viên"}
            </p>
            <p className="text-[11px] text-slate-500">
              {currentAdmin?.email ?? ""}
            </p>
          </div>
        </Link>
      </div>
    </header>
  );
}
