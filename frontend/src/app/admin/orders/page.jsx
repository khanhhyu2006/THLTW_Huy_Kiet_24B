import Link from "next/link";
import {
  EyeIcon,
  OrdersIcon,
  SearchIcon,
  TruckIcon,
} from "@/components/admin/Icons";
import PageHeader from "@/components/admin/PageHeader";
import StatCard from "@/components/admin/StatCard";
import StatusBadge from "@/components/admin/StatusBadge";
import Table from "@/components/admin/Table";
import Pagination from "@/components/ui/Pagination";
import {
  ORDER_STATUS,
  PAYMENT_METHODS,
  PAYMENT_STATUS,
  getOrderItems,
  orders,
} from "@/data/mock";
import { formatDate, formatPrice } from "@/lib/format";
import { paginate } from "@/lib/paginate";

export const metadata = {
  title: "Quản lý đơn hàng",
};

const STATUS_TABS = [
  { key: "", label: "Tất cả" },
  { key: "pending", label: ORDER_STATUS.pending },
  { key: "confirmed", label: ORDER_STATUS.confirmed },
  { key: "shipping", label: ORDER_STATUS.shipping },
  { key: "delivered", label: ORDER_STATUS.delivered },
  { key: "completed", label: ORDER_STATUS.completed },
  { key: "cancelled", label: ORDER_STATUS.cancelled },
];

export default async function AdminOrdersPage({ searchParams }) {
  const sp = await searchParams;
  const status = sp?.status ?? "";
  const paymentStatus = sp?.payment_status ?? "";
  const paymentMethod = sp?.payment_method ?? "";
  const q = (sp?.q ?? "").trim();
  const page = Number(sp?.page) || 1;

  const sortedOrders = [...orders].sort((a, b) =>
    b.created_at.localeCompare(a.created_at)
  );

  const filtered = sortedOrders.filter((o) => {
    if (status && o.order_status !== status) return false;
    if (paymentStatus && o.payment_status !== paymentStatus) return false;
    if (paymentMethod && o.payment_method !== paymentMethod) return false;
    if (q) {
      const keyword = q.toLowerCase();
      const matched =
        o.order_code.toLowerCase().includes(keyword) ||
        o.receiver_name.toLowerCase().includes(keyword) ||
        o.receiver_phone.toLowerCase().includes(keyword) ||
        (o.tracking_code ?? "").toLowerCase().includes(keyword);
      if (!matched) return false;
    }
    return true;
  });

  const { data: pagedOrders, meta } = paginate(filtered, page, 5);

  // Thống kê nhanh
  const countByStatus = (key) =>
    key === ""
      ? orders.length
      : orders.filter((o) => o.order_status === key).length;

  const validRevenue = orders
    .filter((o) => o.order_status !== "cancelled")
    .reduce((sum, o) => sum + o.total_amount, 0);

  const hasFilters = Boolean(status || paymentStatus || paymentMethod || q);

  function tabHref(nextStatus) {
    const params = new URLSearchParams();
    if (nextStatus) params.set("status", nextStatus);
    if (q) params.set("q", q);
    if (paymentStatus) params.set("payment_status", paymentStatus);
    if (paymentMethod) params.set("payment_method", paymentMethod);
    const qs = params.toString();
    return qs ? `/admin/orders?${qs}` : "/admin/orders";
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Quản lý đơn hàng"
        description="Theo dõi trạng thái xử lý, thanh toán và mã vận đơn của toàn bộ đơn hàng."
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Đơn hàng" },
        ]}
      />

      {/* KPI tóm tắt */}
      <section aria-label="Thống kê đơn hàng" className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard
          label="Tổng đơn hàng"
          value={orders.length}
          icon={OrdersIcon}
          tone="brand"
          hint={`Doanh thu hợp lệ ${formatPrice(validRevenue)}`}
        />
        <StatCard
          label="Chờ xác nhận"
          value={countByStatus("pending")}
          tone={countByStatus("pending") > 0 ? "warning" : "default"}
          href="/admin/orders?status=pending"
          hrefLabel="Lọc ngay"
        />
        <StatCard
          label="Đang vận chuyển"
          value={countByStatus("shipping")}
          icon={TruckIcon}
          tone="default"
          href="/admin/orders?status=shipping"
          hrefLabel="Theo dõi"
        />
        <StatCard
          label="Hoàn tất"
          value={countByStatus("completed")}
          tone="success"
          hint={`${countByStatus("cancelled")} đơn đã hủy`}
        />
      </section>

      {/* Tab lọc nhanh theo 6 trạng thái đơn hàng */}
      <nav
        aria-label="Lọc theo trạng thái đơn hàng"
        className="flex gap-1.5 overflow-x-auto border-b border-slate-200 pb-px"
      >
        {STATUS_TABS.map((tab) => {
          const active = status === tab.key;
          const count = countByStatus(tab.key);
          return (
            <Link
              key={tab.key || "all"}
              href={tabHref(tab.key)}
              aria-current={active ? "page" : undefined}
              className={`inline-flex shrink-0 items-center gap-2 border-b-2 px-3.5 py-2.5 text-sm font-medium transition-colors ${
                active
                  ? "border-brand text-brand"
                  : "border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900"
              }`}
            >
              <span>{tab.label}</span>
              <span
                className={`tabular-nums rounded-full px-1.5 py-0.5 text-[11px] font-semibold leading-none ${
                  active
                    ? "bg-blue-50 text-brand"
                    : "bg-slate-100 text-slate-600"
                }`}
              >
                {count}
              </span>
            </Link>
          );
        })}
      </nav>

      {/* Bộ lọc chi tiết */}
      <form
        method="GET"
        action="/admin/orders"
        className="admin-card flex flex-col gap-3 p-4 lg:flex-row lg:items-end"
      >
        {status && <input type="hidden" name="status" value={status} />}

        <div className="flex-1">
          <label htmlFor="orders-q" className="mb-1 block text-xs font-medium text-slate-600">
            Tìm đơn hàng
          </label>
          <div className="relative">
            <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
              <SearchIcon className="h-4 w-4" />
            </span>
            <input
              id="orders-q"
              name="q"
              type="search"
              defaultValue={q}
              placeholder="Mã đơn, tên người nhận, SĐT hoặc mã vận đơn..."
              className="input pl-9"
            />
          </div>
        </div>

        <div className="grid grid-cols-2 gap-3 sm:flex sm:items-end">
          <div className="sm:w-44">
            <label htmlFor="orders-pay-status" className="mb-1 block text-xs font-medium text-slate-600">
              Thanh toán
            </label>
            <select
              id="orders-pay-status"
              name="payment_status"
              defaultValue={paymentStatus}
              className="input"
            >
              <option value="">Tất cả</option>
              {Object.entries(PAYMENT_STATUS).map(([k, label]) => (
                <option key={k} value={k}>
                  {label}
                </option>
              ))}
            </select>
          </div>

          <div className="sm:w-48">
            <label htmlFor="orders-pay-method" className="mb-1 block text-xs font-medium text-slate-600">
              Phương thức
            </label>
            <select
              id="orders-pay-method"
              name="payment_method"
              defaultValue={paymentMethod}
              className="input"
            >
              <option value="">Tất cả phương thức</option>
              {Object.entries(PAYMENT_METHODS).map(([k, label]) => (
                <option key={k} value={k}>
                  {label}
                </option>
              ))}
            </select>
          </div>
        </div>

        <div className="flex items-center gap-2">
          <button type="submit" className="btn">
            Áp dụng
          </button>
          {hasFilters && (
            <Link href="/admin/orders" className="btn-outline">
              Đặt lại
            </Link>
          )}
        </div>
      </form>

      {/* Bảng đơn hàng */}
      <Table
        caption="Danh sách đơn hàng"
        headers={[
          "Mã đơn & Ngày đặt",
          "Người nhận",
          "Sản phẩm",
          { label: "Tổng tiền", className: "text-right" },
          "Thanh toán",
          "Trạng thái đơn",
          { label: "Thao tác", className: "text-right" },
        ]}
      >
        {pagedOrders.length === 0 ? (
          <tr>
            <td colSpan={7} className="py-12 text-center">
              <p className="text-sm font-medium text-slate-900">
                Không có đơn hàng nào khớp bộ lọc.
              </p>
              <p className="mt-1 text-xs text-slate-500">
                Thử chọn tab trạng thái khác hoặc xóa từ khóa tìm kiếm.
              </p>
              {hasFilters && (
                <Link href="/admin/orders" className="btn-outline mt-4 text-xs">
                  Xem toàn bộ đơn hàng
                </Link>
              )}
            </td>
          </tr>
        ) : (
          pagedOrders.map((order) => {
            const items = getOrderItems(order.id);
            const totalQty = items.reduce((sum, i) => sum + i.quantity, 0);
            const firstItem = items[0];

            return (
              <tr key={order.id}>
                <td>
                  <Link
                    href={`/admin/orders/${order.id}`}
                    className="tabular-nums font-semibold text-slate-900 hover:text-brand"
                  >
                    {order.order_code}
                  </Link>
                  <p className="tabular-nums mt-0.5 text-xs text-slate-500">
                    {formatDate(order.created_at)}
                  </p>
                  {order.tracking_code && (
                    <p className="mt-0.5 inline-flex items-center gap-1 text-[11px] font-medium text-indigo-700">
                      <TruckIcon className="h-3 w-3" />
                      {order.shipping_provider} · {order.tracking_code}
                    </p>
                  )}
                </td>
                <td>
                  <p className="font-medium text-slate-900">{order.receiver_name}</p>
                  <p className="tabular-nums text-xs text-slate-500">{order.receiver_phone}</p>
                </td>
                <td>
                  <p className="max-w-56 truncate text-slate-800">
                    {firstItem?.product_name ?? "—"}
                  </p>
                  <p className="tabular-nums mt-0.5 text-xs text-slate-500">
                    {totalQty} sản phẩm
                    {items.length > 1 ? ` (${items.length} dòng)` : ""}
                  </p>
                </td>
                <td className="tabular-nums text-right">
                  <p className="font-semibold text-slate-900">
                    {formatPrice(order.total_amount)}
                  </p>
                  {order.voucher_code && (
                    <p className="mt-0.5 text-[11px] font-medium text-emerald-700">
                      Mã {order.voucher_code} (-{formatPrice(order.discount_amount)})
                    </p>
                  )}
                </td>
                <td>
                  <StatusBadge status={order.payment_status} type="payment" />
                  <p className="mt-1 text-xs text-slate-500">
                    {PAYMENT_METHODS[order.payment_method] ?? order.payment_method}
                  </p>
                </td>
                <td>
                  <StatusBadge status={order.order_status} type="order" />
                </td>
                <td className="text-right">
                  <Link
                    href={`/admin/orders/${order.id}`}
                    className="btn-outline px-3 py-1.5 text-xs"
                  >
                    <EyeIcon className="h-3.5 w-3.5" />
                    Chi tiết
                  </Link>
                </td>
              </tr>
            );
          })
        )}
      </Table>

      <Pagination
        meta={meta}
        basePath="/admin/orders"
        query={{
          status,
          payment_status: paymentStatus,
          payment_method: paymentMethod,
          q,
        }}
      />
    </div>
  );
}
