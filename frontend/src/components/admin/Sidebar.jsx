"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  DashboardIcon,
  FileTextIcon,
  FolderIcon,
  ImageIcon,
  LogOutIcon,
  MailIcon,
  MenuNavIcon,
  OrdersIcon,
  PackageIcon,
  SettingsIcon,
  StoreIcon,
  TagIcon,
  TicketIcon,
  UsersIcon,
  WarehouseIcon,
} from "@/components/admin/Icons";
import { contacts, orders, settings } from "@/data/mock";

const pendingOrdersCount = orders.filter((o) => o.order_status === "pending").length;
const pendingContactsCount = contacts.filter((c) => c.status === "pending").length;

export const ADMIN_NAV_GROUPS = [
  {
    label: "Tổng quan",
    items: [
      { href: "/admin", label: "Dashboard", icon: DashboardIcon, exact: true },
    ],
  },
  {
    label: "Bán hàng",
    items: [
      { href: "/admin/orders", label: "Đơn hàng", icon: OrdersIcon, badge: pendingOrdersCount },
      { href: "/admin/promotions", label: "Khuyến mãi", icon: TicketIcon },
      { href: "/admin/users", label: "Thành viên", icon: UsersIcon },
    ],
  },
  {
    label: "Sản phẩm & Kho",
    items: [
      { href: "/admin/products", label: "Sản phẩm", icon: PackageIcon },
      { href: "/admin/categories", label: "Danh mục", icon: FolderIcon },
      { href: "/admin/brands", label: "Thương hiệu", icon: TagIcon },
      { href: "/admin/stock", label: "Kho hàng", icon: WarehouseIcon },
    ],
  },
  {
    label: "Nội dung",
    items: [
      { href: "/admin/post-categories", label: "Chủ đề bài viết", icon: FolderIcon },
      { href: "/admin/posts", label: "Bài viết", icon: FileTextIcon },
      { href: "/admin/pages", label: "Trang đơn", icon: FileTextIcon },
      { href: "/admin/menus", label: "Menu điều hướng", icon: MenuNavIcon },
      { href: "/admin/banners", label: "Banner", icon: ImageIcon },
    ],
  },
  {
    label: "Hệ thống",
    items: [
      { href: "/admin/contacts", label: "Liên hệ", icon: MailIcon, badge: pendingContactsCount },
      { href: "/admin/settings", label: "Cấu hình website", icon: SettingsIcon },
    ],
  },
];

export function getAdminSectionTitle(pathname) {
  if (pathname === "/admin") return "Dashboard tổng quan";
  for (const group of ADMIN_NAV_GROUPS) {
    for (const item of group.items) {
      if (!item.exact && (pathname === item.href || pathname.startsWith(`${item.href}/`))) {
        return item.label;
      }
    }
  }
  return "Quản trị hệ thống";
}

function isRouteActive(pathname, item) {
  if (item.exact) return pathname === item.href;
  return pathname === item.href || pathname.startsWith(`${item.href}/`);
}

export default function Sidebar({ onNavigate }) {
  const pathname = usePathname();

  return (
    <div className="flex h-full flex-col bg-slate-950 text-slate-300">
      {/* Thương hiệu */}
      <div className="flex h-16 shrink-0 items-center justify-between border-b border-slate-800/80 px-5">
        <Link
          href="/admin"
          onClick={onNavigate}
          className="flex items-center gap-2.5 text-white focus-visible:rounded-md"
        >
          <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-brand text-sm font-bold tracking-tight text-white">
            {(settings.site_name || "A").charAt(0).toUpperCase()}
          </span>
          <div className="min-w-0 leading-tight">
            <p className="truncate text-sm font-semibold text-white">
              {settings.site_name}
            </p>
            <p className="text-[11px] text-slate-400">Quản trị hệ thống</p>
          </div>
        </Link>
      </div>

      {/* Điều hướng chia nhóm */}
      <nav aria-label="Điều hướng quản trị" className="flex-1 space-y-5 overflow-y-auto px-3 py-4">
        {ADMIN_NAV_GROUPS.map((group) => (
          <div key={group.label}>
            <p className="mb-1.5 px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
              {group.label}
            </p>
            <ul className="space-y-0.5">
              {group.items.map((item) => {
                const active = isRouteActive(pathname, item);
                const Icon = item.icon;
                return (
                  <li key={item.href}>
                    <Link
                      href={item.href}
                      onClick={onNavigate}
                      aria-current={active ? "page" : undefined}
                      className={`flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 ${
                        active
                          ? "bg-brand text-white"
                          : "text-slate-300 hover:bg-slate-800/80 hover:text-white"
                      }`}
                    >
                      <span className="flex min-w-0 items-center gap-2.5">
                        <Icon
                          className={`h-4 w-4 shrink-0 ${
                            active ? "text-white" : "text-slate-400"
                          }`}
                        />
                        <span className="truncate">{item.label}</span>
                      </span>
                      {item.badge > 0 && (
                        <span
                          aria-label={`${item.badge} mục chờ xử lý`}
                          className={`tabular-nums rounded-full px-1.5 py-0.5 text-[11px] font-semibold leading-none ${
                            active
                              ? "bg-white/20 text-white"
                              : "bg-amber-500/20 text-amber-300"
                          }`}
                        >
                          {item.badge}
                        </span>
                      )}
                    </Link>
                  </li>
                );
              })}
            </ul>
          </div>
        ))}
      </nav>

      {/* Hành động đáy tách biệt */}
      <div className="shrink-0 space-y-1 border-t border-slate-800/80 p-3">
        <Link
          href="/"
          onClick={onNavigate}
          className="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-300 transition-colors duration-150 hover:bg-slate-800/80 hover:text-white"
        >
          <StoreIcon className="h-4 w-4 text-slate-400" />
          Xem cửa hàng
        </Link>
        <Link
          href="/admin/login"
          onClick={onNavigate}
          className="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-red-300 transition-colors duration-150 hover:bg-red-950/60 hover:text-red-200"
        >
          <LogOutIcon className="h-4 w-4" />
          Đăng xuất
        </Link>
      </div>
    </div>
  );
}
