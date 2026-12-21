import Link from "next/link";
import {
  CheckCircleIcon,
  ClockIcon,
  EyeIcon,
  MailIcon,
  SearchIcon,
} from "@/components/admin/Icons";
import PageHeader from "@/components/admin/PageHeader";
import StatCard from "@/components/admin/StatCard";
import StatusBadge from "@/components/admin/StatusBadge";
import Table from "@/components/admin/Table";
import { CONTACT_STATUS, contacts, getUserById } from "@/data/mock";
import { formatDate } from "@/lib/format";

export const metadata = {
  title: "Quản lý liên hệ",
};

const TABS = [
  { key: "", label: "Tất cả" },
  { key: "pending", label: CONTACT_STATUS.pending },
  { key: "replied", label: CONTACT_STATUS.replied },
];

export default async function AdminContactsPage({ searchParams }) {
  const sp = await searchParams;
  const status = sp?.status ?? "";
  const q = (sp?.q ?? "").trim();

  const sorted = [...contacts].sort((a, b) =>
    b.created_at.localeCompare(a.created_at)
  );

  const filtered = sorted.filter((c) => {
    if (status && c.status !== status) return false;
    if (q) {
      const keyword = q.toLowerCase();
      const matched =
        c.name.toLowerCase().includes(keyword) ||
        c.email.toLowerCase().includes(keyword) ||
        (c.phone ?? "").toLowerCase().includes(keyword) ||
        c.subject.toLowerCase().includes(keyword) ||
        c.message.toLowerCase().includes(keyword);
      if (!matched) return false;
    }
    return true;
  });

  const pendingCount = contacts.filter((c) => c.status === "pending").length;
  const repliedCount = contacts.filter((c) => c.status === "replied").length;
  const hasFilters = Boolean(status || q);

  function tabHref(nextStatus) {
    const params = new URLSearchParams();
    if (nextStatus) params.set("status", nextStatus);
    if (q) params.set("q", q);
    const qs = params.toString();
    return qs ? `/admin/contacts?${qs}` : "/admin/contacts";
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Quản lý liên hệ"
        description="Tiếp nhận và phản hồi yêu cầu tư vấn, bảo hành từ khách hàng qua biểu mẫu liên hệ."
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Liên hệ" },
        ]}
      />

      <section aria-label="Thống kê liên hệ" className="grid gap-4 sm:grid-cols-3">
        <StatCard label="Tổng yêu cầu" value={contacts.length} icon={MailIcon} tone="brand" />
        <StatCard
          label="Chưa xử lý"
          value={pendingCount}
          icon={ClockIcon}
          tone={pendingCount > 0 ? "warning" : "default"}
          href="/admin/contacts?status=pending"
          hrefLabel="Cần phản hồi"
        />
        <StatCard
          label="Đã phản hồi"
          value={repliedCount}
          icon={CheckCircleIcon}
          tone="success"
          hint={`${Math.round((repliedCount / Math.max(contacts.length, 1)) * 100)}% đã xử lý`}
        />
      </section>

      {/* Tab lọc trạng thái */}
      <nav
        aria-label="Lọc liên hệ theo trạng thái"
        className="flex gap-1.5 overflow-x-auto border-b border-slate-200 pb-px"
      >
        {TABS.map((tab) => {
          const active = status === tab.key;
          const count =
            tab.key === ""
              ? contacts.length
              : tab.key === "pending"
                ? pendingCount
                : repliedCount;
          return (
            <Link
              key={tab.key || "all"}
              href={tabHref(tab.key)}
              aria-current={active ? "page" : undefined}
              className={`inline-flex shrink-0 items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition-colors ${
                active
                  ? "border-brand text-brand"
                  : "border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900"
              }`}
            >
              <span>{tab.label}</span>
              <span
                className={`tabular-nums rounded-full px-1.5 py-0.5 text-[11px] font-semibold ${
                  active ? "bg-blue-50 text-brand" : "bg-slate-100 text-slate-600"
                }`}
              >
                {count}
              </span>
            </Link>
          );
        })}
      </nav>

      {/* Thanh tìm kiếm */}
      <form
        method="GET"
        action="/admin/contacts"
        className="admin-card flex flex-col gap-3 p-4 sm:flex-row sm:items-end"
      >
        {status && <input type="hidden" name="status" value={status} />}
        <div className="flex-1">
          <label htmlFor="contacts-q" className="mb-1 block text-xs font-medium text-slate-600">
            Tìm kiếm liên hệ
          </label>
          <div className="relative">
            <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
              <SearchIcon className="h-4 w-4" />
            </span>
            <input
              id="contacts-q"
              name="q"
              type="search"
              defaultValue={q}
              placeholder="Tên khách hàng, email, tiêu đề hoặc nội dung..."
              className="input pl-9"
            />
          </div>
        </div>
        <div className="flex items-center gap-2">
          <button type="submit" className="btn">
            Tìm kiếm
          </button>
          {hasFilters && (
            <Link href="/admin/contacts" className="btn-outline">
              Xóa lọc
            </Link>
          )}
        </div>
      </form>

      {/* Bảng liên hệ */}
      <Table
        caption="Danh sách liên hệ khách hàng"
        headers={[
          "Người gửi",
          "Tiêu đề & Nội dung",
          "Thời gian gửi",
          "Trạng thái",
          "Phản hồi",
          { label: "Thao tác", className: "text-right" },
        ]}
      >
        {filtered.length === 0 ? (
          <tr>
            <td colSpan={6} className="py-12 text-center">
              <p className="text-sm font-medium text-slate-900">
                Không có liên hệ nào phù hợp với bộ lọc.
              </p>
              {hasFilters && (
                <Link href="/admin/contacts" className="btn-outline mt-4 text-xs">
                  Hiển thị toàn bộ liên hệ
                </Link>
              )}
            </td>
          </tr>
        ) : (
          filtered.map((item) => {
            const replier = item.replied_by ? getUserById(item.replied_by) : null;
            return (
              <tr key={item.id}>
                <td>
                  <p className="font-semibold text-slate-900">{item.name}</p>
                  <p className="text-xs text-slate-500">{item.email}</p>
                  {item.phone && (
                    <p className="tabular-nums text-xs text-slate-500">{item.phone}</p>
                  )}
                </td>
                <td>
                  <Link
                    href={`/admin/contacts/${item.id}`}
                    className="block max-w-md font-semibold text-slate-900 hover:text-brand"
                  >
                    {item.subject}
                  </Link>
                  <p className="mt-0.5 line-clamp-2 max-w-md text-xs text-slate-600">
                    {item.message}
                  </p>
                </td>
                <td className="tabular-nums whitespace-nowrap text-xs text-slate-600">
                  {formatDate(item.created_at)}
                </td>
                <td>
                  <StatusBadge status={item.status} type="contact" />
                </td>
                <td className="text-xs text-slate-600">
                  {item.replied_at ? (
                    <div>
                      <p className="font-medium text-slate-800">
                        {replier?.name ?? "Quản trị viên"}
                      </p>
                      <p className="tabular-nums text-slate-500">
                        {formatDate(item.replied_at)}
                      </p>
                    </div>
                  ) : (
                    <span className="text-slate-400">Chưa phản hồi</span>
                  )}
                </td>
                <td className="text-right">
                  <Link
                    href={`/admin/contacts/${item.id}`}
                    className={
                      item.status === "pending"
                        ? "btn px-3 py-1.5 text-xs"
                        : "btn-outline px-3 py-1.5 text-xs"
                    }
                  >
                    <EyeIcon className="h-3.5 w-3.5" />
                    {item.status === "pending" ? "Phản hồi" : "Xem chi tiết"}
                  </Link>
                </td>
              </tr>
            );
          })
        )}
      </Table>
    </div>
  );
}
