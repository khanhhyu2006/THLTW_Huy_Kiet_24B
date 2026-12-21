import Link from "next/link";
import { notFound } from "next/navigation";
import {
  CheckCircleIcon,
  ClockIcon,
  DollarIcon,
  MailIcon,
  MapPinIcon,
  OrdersIcon,
  PencilIcon,
  PhoneIcon,
  StarIcon,
} from "@/components/admin/Icons";
import PageHeader from "@/components/admin/PageHeader";
import StatCard from "@/components/admin/StatCard";
import StatusBadge from "@/components/admin/StatusBadge";
import Table from "@/components/admin/Table";
import UserStatusAction from "@/components/admin/users/UserStatusAction";
import {
  getProductById,
  getUserAddresses,
  getUserById,
  orders,
  reviews,
} from "@/data/mock";
import { formatDate, formatPrice } from "@/lib/format";

export async function generateMetadata({ params }) {
  const { id } = await params;
  const user = getUserById(id);
  return {
    title: user ? `Thành viên: ${user.name}` : "Chi tiết thành viên",
  };
}

export default async function AdminUserDetailPage({ params }) {
  const { id } = await params;
  const user = getUserById(id);

  if (!user) {
    notFound();
  }

  const addresses = getUserAddresses(user.id);
  const userOrders = orders
    .filter((o) => o.user_id === user.id)
    .sort((a, b) => b.created_at.localeCompare(a.created_at));
  const userReviews = reviews.filter((r) => r.user_id === user.id);

  const validOrders = userOrders.filter((o) => o.order_status !== "cancelled");
  const totalSpent = validOrders.reduce((sum, o) => sum + o.total_amount, 0);
  const avgOrder = validOrders.length > 0 ? Math.round(totalSpent / validOrders.length) : 0;

  const initials = user.name
    .split(" ")
    .filter(Boolean)
    .slice(-2)
    .map((part) => part[0]?.toUpperCase() ?? "")
    .join("");

  return (
    <div className="space-y-6">
      <PageHeader
        title={user.name}
        description={`Mã thành viên #${user.id} · Tham gia từ ${formatDate(user.created_at)}`}
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Thành viên", href: "/admin/users" },
          { label: user.name },
        ]}
        backHref="/admin/users"
        backLabel="Về danh sách thành viên"
        actions={
          <Link href={`/admin/users/${user.id}/edit`} className="btn">
            <PencilIcon className="h-4 w-4" />
            Chỉnh sửa hồ sơ
          </Link>
        }
      />

      {/* Thẻ tóm tắt hồ sơ & trạng thái tài khoản */}
      <section className="admin-card flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
        <div className="flex items-center gap-4">
          <span
            aria-hidden="true"
            className={`flex h-14 w-14 shrink-0 items-center justify-center rounded-full text-lg font-semibold ${
              user.role === "admin" ? "bg-slate-900 text-white" : "bg-blue-50 text-blue-700"
            }`}
          >
            {initials}
          </span>
          <div className="min-w-0">
            <div className="flex flex-wrap items-center gap-2">
              <h2 className="text-lg font-semibold text-slate-900">{user.name}</h2>
              <StatusBadge status={user.role} type="role" />
            </div>
            <div className="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
              <span className="inline-flex items-center gap-1.5">
                <MailIcon className="h-3.5 w-3.5 text-slate-400" />
                {user.email}
              </span>
              {user.email_verified_at ? (
                <span className="inline-flex items-center gap-1 font-medium text-emerald-700">
                  <CheckCircleIcon className="h-3.5 w-3.5" />
                  Đã xác thực email
                </span>
              ) : (
                <span className="inline-flex items-center gap-1 font-medium text-amber-700">
                  <ClockIcon className="h-3.5 w-3.5" />
                  Chưa xác thực email
                </span>
              )}
            </div>
          </div>
        </div>

        <UserStatusAction initialStatus={user.status} userName={user.name} />
      </section>

      {/* 3 chỉ số mua sắm của thành viên */}
      <section aria-label="Tổng quan hoạt động mua sắm" className="grid gap-4 sm:grid-cols-3">
        <StatCard
          label="Tổng chi tiêu hợp lệ"
          value={formatPrice(totalSpent)}
          icon={DollarIcon}
          tone="brand"
          hint={avgOrder > 0 ? `Trung bình ${formatPrice(avgOrder)}/đơn` : "Chưa có giao dịch"}
        />
        <StatCard
          label="Đơn hàng đã đặt"
          value={userOrders.length}
          icon={OrdersIcon}
          tone="success"
          hint={`${validOrders.length} đơn hợp lệ · ${userOrders.length - validOrders.length} đơn hủy`}
        />
        <StatCard
          label="Địa chỉ & Đánh giá"
          value={`${addresses.length} địa chỉ`}
          icon={MapPinIcon}
          tone="default"
          hint={`${userReviews.length} đánh giá sản phẩm`}
        />
      </section>

      <div className="grid gap-6 xl:grid-cols-12">
        {/* Cột trái (4 cột): Thông tin liên hệ + Sổ địa chỉ */}
        <div className="min-w-0 space-y-6 xl:col-span-4">
          <section className="admin-card p-5">
            <h2 className="text-base font-semibold text-slate-900">Thông tin liên hệ</h2>
            <dl className="mt-4 space-y-3 text-sm">
              <div className="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                <dt className="inline-flex items-center gap-1.5 text-slate-500">
                  <PhoneIcon className="h-4 w-4" />
                  Điện thoại
                </dt>
                <dd className="tabular-nums text-right font-medium text-slate-900">
                  {user.phone ?? "Chưa cập nhật"}
                </dd>
              </div>
              <div className="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                <dt className="inline-flex items-center gap-1.5 text-slate-500">
                  <MailIcon className="h-4 w-4" />
                  Email
                </dt>
                <dd className="break-all text-right font-medium text-slate-900">{user.email}</dd>
              </div>
              <div className="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                <dt className="inline-flex shrink-0 items-center gap-1.5 text-slate-500">
                  <MapPinIcon className="h-4 w-4" />
                  Địa chỉ hồ sơ
                </dt>
                <dd className="text-right text-slate-800">{user.address ?? "Chưa cập nhật"}</dd>
              </div>
              <div className="flex items-start justify-between gap-3">
                <dt className="text-slate-500">Cập nhật gần nhất</dt>
                <dd className="tabular-nums text-right text-xs text-slate-600">
                  {formatDate(user.updated_at)}
                </dd>
              </div>
            </dl>
          </section>

          <section className="admin-card p-5">
            <div className="flex items-center justify-between">
              <h2 className="text-base font-semibold text-slate-900">Sổ địa chỉ giao hàng</h2>
              <span className="tabular-nums rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                {addresses.length}
              </span>
            </div>

            {addresses.length === 0 ? (
              <p className="mt-4 rounded-lg border border-dashed border-slate-200 p-4 text-center text-xs text-slate-500">
                Thành viên chưa lưu địa chỉ giao hàng nào trong bảng <code className="font-mono">user_addresses</code>.
              </p>
            ) : (
              <ul className="mt-4 space-y-3">
                {addresses.map((addr) => (
                  <li
                    key={addr.id}
                    className={`rounded-lg border p-3.5 text-sm ${
                      addr.is_default === 1
                        ? "border-blue-200 bg-blue-50/40"
                        : "border-slate-200 bg-white"
                    }`}
                  >
                    <div className="flex items-center justify-between gap-2">
                      <p className="font-semibold text-slate-900">{addr.receiver_name}</p>
                      {addr.is_default === 1 && (
                        <span className="rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-semibold text-blue-800">
                          Mặc định
                        </span>
                      )}
                    </div>
                    <p className="tabular-nums mt-0.5 text-xs text-slate-600">
                      {addr.receiver_phone}
                    </p>
                    <p className="mt-1.5 text-xs leading-relaxed text-slate-700">
                      {addr.address_detail}, {addr.ward}, {addr.district}, {addr.province}
                    </p>
                  </li>
                ))}
              </ul>
            )}
          </section>
        </div>

        {/* Cột phải (8 cột): Lịch sử đơn hàng + Đánh giá sản phẩm */}
        <div className="min-w-0 space-y-6 xl:col-span-8">
          <section className="space-y-3">
            <div className="flex items-center justify-between">
              <h2 className="text-base font-semibold text-slate-900">
                Lịch sử đơn hàng ({userOrders.length})
              </h2>
              <Link href="/admin/orders" className="text-xs font-medium text-brand hover:underline">
                Tất cả đơn hàng
              </Link>
            </div>

            <Table
              caption={`Lịch sử đơn hàng của ${user.name}`}
              headers={[
                "Mã đơn",
                "Ngày đặt",
                { label: "Tổng tiền", className: "text-right" },
                "Trạng thái",
                { label: "Thao tác", className: "text-right" },
              ]}
            >
              {userOrders.length === 0 ? (
                <tr>
                  <td colSpan={5} className="py-10 text-center text-sm text-slate-500">
                    Thành viên này chưa có đơn hàng nào.
                  </td>
                </tr>
              ) : (
                userOrders.map((order) => (
                  <tr key={order.id}>
                    <td className="tabular-nums font-semibold text-slate-900">
                      <Link href={`/admin/orders/${order.id}`} className="hover:text-brand">
                        {order.order_code}
                      </Link>
                    </td>
                    <td className="tabular-nums whitespace-nowrap text-xs text-slate-600">
                      {formatDate(order.created_at)}
                    </td>
                    <td className="tabular-nums text-right">
                      <p className="font-semibold text-slate-900">
                        {formatPrice(order.total_amount)}
                      </p>
                      <div className="mt-1 flex justify-end">
                        <StatusBadge status={order.payment_status} type="payment" />
                      </div>
                    </td>
                    <td>
                      <StatusBadge status={order.order_status} type="order" />
                    </td>
                    <td className="text-right">
                      <Link
                        href={`/admin/orders/${order.id}`}
                        className="btn-ghost text-xs text-brand hover:bg-blue-50 hover:text-brand-hover"
                      >
                        Xem đơn
                      </Link>
                    </td>
                  </tr>
                ))
              )}
            </Table>
          </section>

          <section className="admin-card p-5">
            <h2 className="text-base font-semibold text-slate-900">
              Đánh giá sản phẩm ({userReviews.length})
            </h2>
            {userReviews.length === 0 ? (
              <p className="mt-3 text-sm text-slate-500">
                Chưa có đánh giá sản phẩm nào từ thành viên này.
              </p>
            ) : (
              <ul className="mt-4 divide-y divide-slate-100">
                {userReviews.map((review) => {
                  const product = getProductById(review.product_id);
                  return (
                    <li key={review.id} className="py-3.5 first:pt-0 last:pb-0">
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <p className="text-sm font-semibold text-slate-900">
                          {product?.name ?? `Sản phẩm #${review.product_id}`}
                        </p>
                        <div className="flex items-center gap-2">
                          <span className="tabular-nums inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800">
                            <StarIcon className="h-3.5 w-3.5 fill-amber-400 text-amber-500" />
                            {review.rating}/5
                          </span>
                          <span className="tabular-nums text-xs text-slate-500">
                            {formatDate(review.created_at)}
                          </span>
                        </div>
                      </div>
                      <p className="mt-1.5 text-sm text-slate-600">{review.comment}</p>
                    </li>
                  );
                })}
              </ul>
            )}
          </section>
        </div>
      </div>
    </div>
  );
}
