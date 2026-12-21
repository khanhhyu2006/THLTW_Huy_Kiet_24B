import Link from "next/link";
import {
  EyeIcon,
  PencilIcon,
  PlusIcon,
  SearchIcon,
  ShieldCheckIcon,
  UsersIcon,
} from "@/components/admin/Icons";
import PageHeader from "@/components/admin/PageHeader";
import StatCard from "@/components/admin/StatCard";
import StatusBadge from "@/components/admin/StatusBadge";
import Table from "@/components/admin/Table";
import Pagination from "@/components/ui/Pagination";
import { orders, users } from "@/data/mock";
import { formatDate, formatPrice } from "@/lib/format";
import { paginate } from "@/lib/paginate";

export const metadata = {
  title: "Quản lý thành viên",
};

function getInitials(name) {
  return name
    .split(" ")
    .filter(Boolean)
    .slice(-2)
    .map((part) => part[0]?.toUpperCase() ?? "")
    .join("");
}

export default async function AdminUsersPage({ searchParams }) {
  const sp = await searchParams;
  const q = (sp?.q ?? "").trim();
  const role = sp?.role ?? "";
  const status = sp?.status ?? "";
  const page = Number(sp?.page) || 1;

  // Lọc danh sách thành viên theo từ khóa, vai trò và trạng thái
  const filtered = users.filter((u) => {
    if (role && u.role !== role) return false;
    if (status !== "" && String(u.status) !== status) return false;
    if (q) {
      const keyword = q.toLowerCase();
      const matched =
        u.name.toLowerCase().includes(keyword) ||
        u.email.toLowerCase().includes(keyword) ||
        (u.phone ?? "").toLowerCase().includes(keyword);
      if (!matched) return false;
    }
    return true;
  });

  const { data: pagedUsers, meta } = paginate(filtered, page, 5);

  // Thống kê nhanh trên toàn bộ bảng users
  const totalUsers = users.length;
  const activeCount = users.filter((u) => u.status === 1).length;
  const lockedCount = users.filter((u) => u.status === 0).length;
  const adminCount = users.filter((u) => u.role === "admin").length;

  const hasFilters = Boolean(q || role || status !== "");

  return (
    <div className="space-y-6">
      <PageHeader
        title="Quản lý thành viên"
        description="Danh sách tài khoản khách hàng và quản trị viên đồng bộ theo bảng users."
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Thành viên" },
        ]}
        actions={
          <Link href="/admin/users/create" className="btn">
            <PlusIcon className="h-4 w-4" />
            Thêm thành viên
          </Link>
        }
      />

      {/* Chỉ số tóm tắt */}
      <section aria-label="Thống kê thành viên" className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard label="Tổng thành viên" value={totalUsers} icon={UsersIcon} tone="brand" />
        <StatCard
          label="Đang hoạt động"
          value={activeCount}
          hint={`${Math.round((activeCount / totalUsers) * 100)}% tài khoản`}
          tone="success"
        />
        <StatCard
          label="Đang bị khóa"
          value={lockedCount}
          tone={lockedCount > 0 ? "danger" : "default"}
          href="/admin/users?status=0"
          hrefLabel="Xem danh sách"
        />
        <StatCard
          label="Quản trị viên"
          value={adminCount}
          icon={ShieldCheckIcon}
          tone="default"
          href="/admin/users?role=admin"
          hrefLabel="Lọc quản trị"
        />
      </section>

      {/* Thanh tìm kiếm & lọc */}
      <form
        method="GET"
        action="/admin/users"
        className="admin-card flex flex-col gap-3 p-4 lg:flex-row lg:items-end"
      >
        <div className="flex-1">
          <label htmlFor="users-q" className="mb-1 block text-xs font-medium text-slate-600">
            Tìm kiếm thành viên
          </label>
          <div className="relative">
            <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
              <SearchIcon className="h-4 w-4" />
            </span>
            <input
              id="users-q"
              name="q"
              type="search"
              defaultValue={q}
              placeholder="Nhập họ tên, email hoặc số điện thoại..."
              className="input pl-9"
            />
          </div>
        </div>

        <div className="grid grid-cols-2 gap-3 sm:flex sm:items-end">
          <div className="sm:w-44">
            <label htmlFor="users-role" className="mb-1 block text-xs font-medium text-slate-600">
              Vai trò
            </label>
            <select id="users-role" name="role" defaultValue={role} className="input">
              <option value="">Tất cả vai trò</option>
              <option value="customer">Khách hàng</option>
              <option value="admin">Quản trị viên</option>
            </select>
          </div>

          <div className="sm:w-44">
            <label htmlFor="users-status" className="mb-1 block text-xs font-medium text-slate-600">
              Trạng thái
            </label>
            <select id="users-status" name="status" defaultValue={status} className="input">
              <option value="">Tất cả trạng thái</option>
              <option value="1">Hoạt động</option>
              <option value="0">Đã khóa</option>
            </select>
          </div>
        </div>

        <div className="flex items-center gap-2">
          <button type="submit" className="btn">
            Lọc kết quả
          </button>
          {hasFilters && (
            <Link href="/admin/users" className="btn-outline">
              Xóa lọc
            </Link>
          )}
        </div>
      </form>

      {/* Bảng thành viên */}
      <Table
        caption="Danh sách thành viên hệ thống"
        headers={[
          "Thành viên",
          "Liên hệ",
          "Vai trò",
          { label: "Đơn hàng", className: "text-right" },
          "Trạng thái",
          "Ngày tham gia",
          { label: "Thao tác", className: "text-right" },
        ]}
      >
        {pagedUsers.length === 0 ? (
          <tr>
            <td colSpan={7} className="py-12 text-center">
              <p className="text-sm font-medium text-slate-900">
                Không tìm thấy thành viên phù hợp.
              </p>
              <p className="mt-1 text-xs text-slate-500">
                Thử đổi từ khóa tìm kiếm hoặc đặt lại bộ lọc hiện tại.
              </p>
              {hasFilters && (
                <Link href="/admin/users" className="btn-outline mt-4 text-xs">
                  Hiển thị toàn bộ thành viên
                </Link>
              )}
            </td>
          </tr>
        ) : (
          pagedUsers.map((user) => {
            const userOrders = orders.filter((o) => o.user_id === user.id);
            const totalSpent = userOrders
              .filter((o) => o.order_status !== "cancelled")
              .reduce((sum, o) => sum + o.total_amount, 0);

            return (
              <tr key={user.id}>
                <td>
                  <div className="flex items-center gap-3">
                    <span
                      aria-hidden="true"
                      className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold ${
                        user.role === "admin"
                          ? "bg-slate-900 text-white"
                          : "bg-blue-50 text-blue-700"
                      }`}
                    >
                      {getInitials(user.name)}
                    </span>
                    <div className="min-w-0">
                      <Link
                        href={`/admin/users/${user.id}`}
                        className="block truncate font-semibold text-slate-900 hover:text-brand"
                      >
                        {user.name}
                      </Link>
                      <p className="truncate text-xs text-slate-500">{user.email}</p>
                    </div>
                  </div>
                </td>
                <td>
                  <p className="tabular-nums text-slate-800">{user.phone ?? "Chưa cập nhật"}</p>
                  <p className="mt-0.5 max-w-40 truncate text-xs text-slate-500">
                    {user.address ?? "—"}
                  </p>
                </td>
                <td>
                  <StatusBadge status={user.role} type="role" />
                </td>
                <td className="tabular-nums text-right">
                  <p className="font-semibold text-slate-900">{userOrders.length} đơn</p>
                  <p className="text-xs text-slate-500">
                    {totalSpent > 0 ? formatPrice(totalSpent) : "Chưa phát sinh"}
                  </p>
                </td>
                <td>
                  <StatusBadge status={user.status} type="account" />
                </td>
                <td className="tabular-nums whitespace-nowrap text-xs text-slate-600">
                  {formatDate(user.created_at)}
                </td>
                <td>
                  <div className="flex items-center justify-end gap-1">
                    <Link
                      href={`/admin/users/${user.id}`}
                      aria-label={`Xem chi tiết ${user.name}`}
                      className="btn-ghost text-xs text-slate-700"
                    >
                      <EyeIcon className="h-3.5 w-3.5" />
                      Chi tiết
                    </Link>
                    <Link
                      href={`/admin/users/${user.id}/edit`}
                      aria-label={`Chỉnh sửa ${user.name}`}
                      className="btn-ghost text-xs text-brand hover:bg-blue-50 hover:text-brand-hover"
                    >
                      <PencilIcon className="h-3.5 w-3.5" />
                      Sửa
                    </Link>
                  </div>
                </td>
              </tr>
            );
          })
        )}
      </Table>

      <Pagination meta={meta} basePath="/admin/users" query={{ q, role, status }} />
    </div>
  );
}
