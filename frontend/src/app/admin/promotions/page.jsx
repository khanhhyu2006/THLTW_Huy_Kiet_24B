import Link from "next/link";
import { PlusIcon, SearchIcon, TicketIcon } from "@/components/admin/Icons";
import PageHeader from "@/components/admin/PageHeader";
import PromotionsTableClient from "@/components/admin/promotions/PromotionsTableClient";
import StatCard from "@/components/admin/StatCard";
import { vouchers } from "@/data/mock";

export const metadata = {
  title: "Quản lý khuyến mãi",
};

// Mốc tham chiếu cố định khớp bộ dữ liệu mẫu tháng 12/2026
const REF_NOW_MS = new Date("2026-12-21T12:00:00").getTime();

function classifyVoucher(v) {
  const end = new Date(v.end_date.replace(" ", "T")).getTime();
  if (end < REF_NOW_MS) return "expired";
  if (v.is_active !== 1) return "paused";
  return "active";
}

export default async function AdminPromotionsPage({ searchParams }) {
  const sp = await searchParams;
  const q = (sp?.q ?? "").trim();
  const type = sp?.type ?? "";
  const state = sp?.state ?? "";

  const filtered = vouchers.filter((v) => {
    if (type && v.discount_type !== type) return false;
    if (state && classifyVoucher(v) !== state) return false;
    if (q) {
      const keyword = q.toLowerCase();
      const matched =
        v.code.toLowerCase().includes(keyword) ||
        (v.name ?? "").toLowerCase().includes(keyword) ||
        (v.description ?? "").toLowerCase().includes(keyword);
      if (!matched) return false;
    }
    return true;
  });

  const activeCount = vouchers.filter((v) => classifyVoucher(v) === "active").length;
  const expiredCount = vouchers.filter((v) => classifyVoucher(v) === "expired").length;
  const totalUses = vouchers.reduce((sum, v) => sum + v.used_count, 0);
  const hasFilters = Boolean(q || type || state);

  return (
    <div className="space-y-6">
      <PageHeader
        title="Quản lý khuyến mãi"
        description="Thiết lập mã giảm giá theo phần trăm hoặc số tiền cố định, giới hạn lượt dùng và thời gian áp dụng."
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Khuyến mãi" },
        ]}
        actions={
          <Link href="/admin/promotions/create" className="btn">
            <PlusIcon className="h-4 w-4" />
            Tạo mã khuyến mãi
          </Link>
        }
      />

      <section aria-label="Thống kê khuyến mãi" className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard label="Tổng mã voucher" value={vouchers.length} icon={TicketIcon} tone="brand" />
        <StatCard label="Đang áp dụng" value={activeCount} tone="success" />
        <StatCard label="Đã hết hạn" value={expiredCount} tone="default" />
        <StatCard
          label="Tổng lượt đã dùng"
          value={totalUses}
          hint="Tính trên tất cả chiến dịch"
          tone="warning"
        />
      </section>

      <form
        method="GET"
        action="/admin/promotions"
        className="admin-card flex flex-col gap-3 p-4 lg:flex-row lg:items-end"
      >
        <div className="flex-1">
          <label htmlFor="promo-q" className="mb-1 block text-xs font-medium text-slate-600">
            Tìm mã hoặc tên chương trình
          </label>
          <div className="relative">
            <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
              <SearchIcon className="h-4 w-4" />
            </span>
            <input
              id="promo-q"
              name="q"
              type="search"
              defaultValue={q}
              placeholder="Ví dụ: WELCOME10, FREESHIP..."
              className="input pl-9"
            />
          </div>
        </div>

        <div className="grid grid-cols-2 gap-3 sm:flex sm:items-end">
          <div className="sm:w-44">
            <label htmlFor="promo-type" className="mb-1 block text-xs font-medium text-slate-600">
              Loại giảm giá
            </label>
            <select id="promo-type" name="type" defaultValue={type} className="input">
              <option value="">Tất cả loại</option>
              <option value="percent">Theo phần trăm (%)</option>
              <option value="fixed">Số tiền cố định (₫)</option>
            </select>
          </div>

          <div className="sm:w-44">
            <label htmlFor="promo-state" className="mb-1 block text-xs font-medium text-slate-600">
              Trạng thái
            </label>
            <select id="promo-state" name="state" defaultValue={state} className="input">
              <option value="">Tất cả</option>
              <option value="active">Đang áp dụng</option>
              <option value="paused">Tạm dừng</option>
              <option value="expired">Đã hết hạn</option>
            </select>
          </div>
        </div>

        <div className="flex items-center gap-2">
          <button type="submit" className="btn">
            Lọc
          </button>
          {hasFilters && (
            <Link href="/admin/promotions" className="btn-outline">
              Xóa lọc
            </Link>
          )}
        </div>
      </form>

      <PromotionsTableClient
        key={`${q}-${type}-${state}`}
        initialVouchers={filtered}
        referenceTimestamp={REF_NOW_MS}
      />
    </div>
  );
}
