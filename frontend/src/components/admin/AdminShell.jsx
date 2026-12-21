"use client";

import { usePathname } from "next/navigation";
import { useEffect, useState } from "react";
import { XIcon } from "@/components/admin/Icons";
import Sidebar from "@/components/admin/Sidebar";
import Topbar from "@/components/admin/Topbar";

// Khung trang quản trị. Riêng /admin/login không hiển thị Sidebar và Topbar.
export default function AdminShell({ children }) {
  const pathname = usePathname();
  const [mobileOpen, setMobileOpen] = useState(false);

  useEffect(() => {
    if (!mobileOpen) return;
    function onKeyDown(e) {
      if (e.key === "Escape") setMobileOpen(false);
    }
    window.addEventListener("keydown", onKeyDown);
    return () => window.removeEventListener("keydown", onKeyDown);
  }, [mobileOpen]);

  if (pathname === "/admin/login") {
    return children;
  }

  return (
    <div className="min-h-screen bg-slate-50 text-slate-800">
      <a
        href="#admin-main"
        className="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white"
      >
        Bỏ qua điều hướng, đến nội dung chính
      </a>

      {/* Sidebar cố định trên màn hình lớn */}
      <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 border-r border-slate-800 lg:block">
        <Sidebar />
      </aside>

      {/* Ngăn kéo điều hướng trên thiết bị nhỏ */}
      {mobileOpen && (
        <div
          className="fixed inset-0 z-40 lg:hidden"
          role="dialog"
          aria-modal="true"
          aria-label="Menu quản trị"
        >
          <div
            className="fixed inset-0 bg-slate-950/60"
            onClick={() => setMobileOpen(false)}
          />
          <div className="fixed inset-y-0 left-0 z-50 w-68 max-w-[85vw] shadow-xl">
            <button
              type="button"
              onClick={() => setMobileOpen(false)}
              aria-label="Đóng menu điều hướng"
              className="absolute top-3.5 right-3 z-10 inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white"
            >
              <XIcon className="h-5 w-5" />
            </button>
            <Sidebar onNavigate={() => setMobileOpen(false)} />
          </div>
        </div>
      )}

      {/* Nội dung bên phải */}
      <div className="flex min-h-screen min-w-0 flex-col lg:pl-64">
        <Topbar onOpenMenu={() => setMobileOpen(true)} menuOpen={mobileOpen} />
        <main
          id="admin-main"
          className="mx-auto w-full min-w-0 max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8"
        >
          {children}
        </main>
      </div>
    </div>
  );
}
