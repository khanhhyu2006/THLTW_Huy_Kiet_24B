import Link from "next/link";
import {
  AlertCircleIcon,
  ArrowRightIcon,
  DollarIcon,
  MailIcon,
  OrdersIcon,
  PackageIcon,
  PlusIcon,
  TicketIcon,
  UsersIcon,
} from "@/components/admin/Icons";
import PageHeader from "@/components/admin/PageHeader";
import RevenueChart from "@/components/admin/dashboard/RevenueChart";
import StatCard from "@/components/admin/StatCard";
import StatusBadge from "@/components/admin/StatusBadge";
import Table from "@/components/admin/Table";
import {
  ORDER_STATUS,
  categories,
  contacts,
  orderItems,
  orders,
  products,
  users,
  vouchers,
} from "@/data/mock";
import { formatDate, formatPrice } from "@/lib/format";

export const metadata = {
  title: "Dashboard tổng quan",
};

const ORDER_STATUS_ORDER = [
  "pending",
  "confirmed",
  "shipping",
  "delivered",
  "completed",
  "cancelled",
];

const STATUS_BAR_COLORS = {
  pending: "bg-amber-500",
  confirmed: "bg-blue-500",
  shipping: "bg-indigo-500",
  delivered: "bg-teal-500",
  completed: "bg-emerald-500",
  cancelled: "bg-red-500",
};

export default function AdminDashboardPage() {
  // Tính toán toàn bộ KPI trực tiếp từ mock.js khớp database quanly_phukien
  const validOrders = orders.filter((o) => o.order_status !== "cancelled");
  const totalRevenue = validOrders.reduce((sum, o) => sum + o.total_amount, 0);
  const paidRevenue = orders
    .filter((o) => o.payment_status === "paid")
    .reduce((sum, o) => sum + o.total_amount, 0);

  const pendingOrders = orders.filter((o) => o.order_status === "pending");
  const customers = users.filter((u) => u.role === "customer");
  const activeCustomers = customers.filter((u) => u.status === 1);
  const outOfStockProducts = products.filter((p) => p.stock === 0 && p.status === 1);
  const pendingContacts = contacts.filter((c) => c.status === "pending");
  const activeVouchers = vouchers.filter((v) => v.is_active === 1);

  // Chuỗi doanh thu theo ngày đặt hàng (không tính đơn hủy)
  const dailyMap = new Map();
  validOrders.forEach((order) => {
    const dayKey = order.created_at.slice(0, 10);
    const shortLabel = `${dayKey.slice(8, 10)}/${dayKey.slice(5, 7)}`;
    const prev = dailyMap.get(dayKey) ?? {
      label: shortLabel,
      fullLabel: `Ngày ${shortLabel}/${dayKey.slice(0, 4)}`,
      revenue: 0,
      count: 0,
    };
    prev.revenue += order.total_amount;
    prev.count += 1;
    dailyMap.set(dayKey, prev);
  });
  const dailySeries = Array.from(dailyMap.entries())
    .sort((a, b) => a[0].localeCompare(b[0]))
    .map(([, val]) => val);

  // Doanh thu theo danh mục cha từ order_items (của đơn hợp lệ)
  const validOrderIds = new Set(validOrders.map((o) => o.id));
  const categoryMap = new Map();
  orderItems.forEach((item) => {
    if (!validOrderIds.has(item.order_id)) return;
    const prod = products.find((p) => p.id === item.product_id);
    const cat = categories.find((c) => c.id === prod?.category_id);
    const rootCat = cat?.parent_id
      ? categories.find((c) => c.id === cat.parent_id) ?? cat
      : cat;
    const key = rootCat?.name ?? "Khác";
    const prev = categoryMap.get(key) ?? {
      label: key,
      fullLabel: `Danh mục: ${key}`,
      revenue: 0,
      count: 0,
    };
    prev.revenue += item.line_total;
    prev.count += item.quantity;
    categoryMap.set(key, prev);
  });
  const categorySeries = Array.from(categoryMap.values()).sort(
    (a, b) => b.revenue - a.revenue
  );

  // Đơn hàng mới nhất
  const recentOrders = [...orders]
    .sort((a, b) => b.created_at.localeCompare(a.created_at))
    .slice(0, 5);

  // Top sản phẩm bán chạy
  const topProducts = [...products]
    .filter((p) => p.status === 1)
    .sort((a, b) => b.sold_count - a.sold_count)
    .slice(0, 5);

  return (
    <div className="space-y-6">
      <PageHeader
        title="Dashboard tổng quan"
        description="Theo dõi doanh thu, tình trạng đơn hàng và các mục cần xử lý của Aura Accessories."
        actions={
          <>
            <Link href="/admin/promotions/create" className="btn-outline">
              <PlusIcon className="h-4 w-4" />
              Tạo khuyến mãi
            </Link>
            <Link href="/admin/orders" className="btn">
              Quản lý đơn hàng
            </Link>
          </>
        }
      />

      {/* 4 thẻ KPI chính dùng StatCard */}
      <section aria-label="Chỉ số tổng quan" className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
          label="Doanh thu đơn hợp lệ"
          value={formatPrice(totalRevenue)}
          icon={DollarIcon}
          tone="brand"
          change={`Đã thu ${formatPrice(paidRevenue)}`}
          changeType="up"
          href="/admin/orders"
          hrefLabel="Chi tiết"
        />
        <StatCard
          label="Tổng đơn hàng"
          value={orders.length}
          icon={OrdersIcon}
          tone={pendingOrders.length > 0 ? "warning" : "default"}
          change={`${pendingOrders.length} chờ xác nhận`}
          changeType={pendingOrders.length > 0 ? "neutral" : "up"}
          href="/admin/orders?status=pending"
          hrefLabel="Xử lý ngay"
        />
        <StatCard
          label="Khách hàng"
          value={customers.length}
          icon={UsersIcon}
          tone="success"
          hint={`${activeCustomers.length} đang hoạt động`}
          href="/admin/users"
          hrefLabel="Danh sách"
        />
        <StatCard
          label="Sản phẩm đang bán"
          value={products.filter((p) => p.status === 1).length}
          icon={PackageIcon}
          tone={outOfStockProducts.length > 0 ? "danger" : "default"}
          change={
            outOfStockProducts.length > 0
              ? `${outOfStockProducts.length} hết hàng`
              : "Đủ tồn kho"
          }
          changeType={outOfStockProducts.length > 0 ? "down" : "up"}
          href="/admin/products"
          hrefLabel="Xem kho"
        />
      </section>

      {/* Lưới phân tích và tác vụ vận hành */}
      <div className="grid gap-6 xl:grid-cols-12">
        {/* Cột chính (8 cột): Biểu đồ + Đơn hàng gần đây */}
        <div className="min-w-0 space-y-6 xl:col-span-8">
          <RevenueChart dailySeries={dailySeries} categorySeries={categorySeries} />

          <section aria-labelledby="recent-orders-heading" className="space-y-3">
            <div className="flex items-center justify-between gap-2">
              <div>
                <h2 id="recent-orders-heading" className="text-base font-semibold text-slate-900">
                  Đơn hàng mới nhất
                </h2>
                <p className="text-xs text-slate-500">
                  5 đơn hàng gần đây nhất trong hệ thống.
                </p>
              </div>
              <Link
                href="/admin/orders"
                className="inline-flex items-center gap-1 text-xs font-medium text-brand hover:text-brand-hover"
              >
                Xem tất cả
                <ArrowRightIcon className="h-3.5 w-3.5" />
              </Link>
            </div>

            <Table
              caption="Danh sách 5 đơn hàng mới nhất"
              headers={[
                "Mã đơn",
                "Khách hàng",
                { label: "Tổng tiền", className: "text-right" },
                "Trạng thái",
                { label: "Thao tác", className: "text-right" },
              ]}
            >
              {recentOrders.map((order) => (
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
                  </td>
                  <td>
                    <p className="font-medium text-slate-900">{order.receiver_name}</p>
                    <p className="tabular-nums text-xs text-slate-500">{order.receiver_phone}</p>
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
                      Xử lý
                    </Link>
                  </td>
                </tr>
              ))}
            </Table>
          </section>
        </div>

        {/* Cột phụ (4 cột): Hàng đợi cần xử lý + Phân bố trạng thái + Sản phẩm bán chạy */}
        <div className="min-w-0 space-y-6 xl:col-span-4">
          {/* Hàng đợi cần xử lý */}
          <section aria-labelledby="action-queue-heading" className="admin-card p-5">
            <h2 id="action-queue-heading" className="text-base font-semibold text-slate-900">
              Cần xử lý ngay
            </h2>
            <ul className="mt-3 divide-y divide-slate-100">
              <li>
                <Link
                  href="/admin/orders?status=pending"
                  className="flex items-center justify-between gap-3 py-3 text-sm transition-colors hover:text-brand"
                >
                  <span className="flex items-center gap-2.5">
                    <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                      <OrdersIcon className="h-4 w-4" />
                    </span>
                    <span>
                      <span className="block font-medium text-slate-900">Đơn chờ xác nhận</span>
                      <span className="text-xs text-slate-500">Kiểm tra tồn kho và xác nhận</span>
                    </span>
                  </span>
                  <span className="tabular-nums rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                    {pendingOrders.length}
                  </span>
                </Link>
              </li>

              <li>
                <Link
                  href="/admin/contacts?status=pending"
                  className="flex items-center justify-between gap-3 py-3 text-sm transition-colors hover:text-brand"
                >
                  <span className="flex items-center gap-2.5">
                    <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                      <MailIcon className="h-4 w-4" />
                    </span>
                    <span>
                      <span className="block font-medium text-slate-900">Liên hệ chưa phản hồi</span>
                      <span className="text-xs text-slate-500">Tư vấn size và bảo hành</span>
                    </span>
                  </span>
                  <span className="tabular-nums rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-semibold text-blue-800">
                    {pendingContacts.length}
                  </span>
                </Link>
              </li>

              <li>
                <Link
                  href="/admin/products"
                  className="flex items-center justify-between gap-3 py-3 text-sm transition-colors hover:text-brand"
                >
                  <span className="flex items-center gap-2.5">
                    <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-700">
                      <AlertCircleIcon className="h-4 w-4" />
                    </span>
                    <span>
                      <span className="block font-medium text-slate-900">Sản phẩm hết hàng</span>
                      <span className="text-xs text-slate-500">Cần tạo phiếu nhập kho</span>
                    </span>
                  </span>
                  <span className="tabular-nums rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800">
                    {outOfStockProducts.length}
                  </span>
                </Link>
              </li>

              <li>
                <Link
                  href="/admin/promotions"
                  className="flex items-center justify-between gap-3 pt-3 text-sm transition-colors hover:text-brand"
                >
                  <span className="flex items-center gap-2.5">
                    <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                      <TicketIcon className="h-4 w-4" />
                    </span>
                    <span>
                      <span className="block font-medium text-slate-900">Voucher đang chạy</span>
                      <span className="text-xs text-slate-500">Theo dõi hạn mức sử dụng</span>
                    </span>
                  </span>
                  <span className="tabular-nums rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                    {activeVouchers.length}
                  </span>
                </Link>
              </li>
            </ul>
          </section>

          {/* Phân bố trạng thái đơn hàng */}
          <section aria-labelledby="order-breakdown-heading" className="admin-card p-5">
            <h2 id="order-breakdown-heading" className="text-base font-semibold text-slate-900">
              Trạng thái đơn hàng
            </h2>
            <p className="mt-0.5 text-xs text-slate-500">
              Bấm vào từng trạng thái để lọc nhanh danh sách đơn.
            </p>
            <ul className="mt-4 space-y-3">
              {ORDER_STATUS_ORDER.map((statusKey) => {
                const count = orders.filter((o) => o.order_status === statusKey).length;
                const pct = orders.length > 0 ? Math.round((count / orders.length) * 100) : 0;
                return (
                  <li key={statusKey}>
                    <Link
                      href={`/admin/orders?status=${statusKey}`}
                      className="group block space-y-1.5"
                    >
                      <div className="flex items-center justify-between text-xs">
                        <span className="font-medium text-slate-700 group-hover:text-brand">
                          {ORDER_STATUS[statusKey]}
                        </span>
                        <span className="tabular-nums text-slate-600">
                          <strong className="text-slate-900">{count}</strong> ({pct}%)
                        </span>
                      </div>
                      <div className="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div
                          style={{ width: `${pct}%` }}
                          className={`h-full rounded-full ${STATUS_BAR_COLORS[statusKey]}`}
                        />
                      </div>
                    </Link>
                  </li>
                );
              })}
            </ul>
          </section>

          {/* Top sản phẩm bán chạy */}
          <section aria-labelledby="top-products-heading" className="admin-card p-5">
            <div className="flex items-center justify-between">
              <h2 id="top-products-heading" className="text-base font-semibold text-slate-900">
                Sản phẩm bán chạy
              </h2>
              <Link href="/admin/products" className="text-xs font-medium text-brand hover:underline">
                Tất cả
              </Link>
            </div>
            <ul className="mt-3 divide-y divide-slate-100">
              {topProducts.map((product) => (
                <li key={product.id} className="flex items-center justify-between gap-3 py-2.5 text-sm">
                  <div className="min-w-0">
                    <p className="truncate font-medium text-slate-900">{product.name}</p>
                    <p className="tabular-nums text-xs text-slate-500">
                      {product.sku} · Tồn: {product.stock}
                    </p>
                  </div>
                  <div className="shrink-0 text-right">
                    <p className="tabular-nums text-xs font-semibold text-slate-900">
                      {formatPrice(product.sale_price ?? product.price)}
                    </p>
                    <p className="tabular-nums text-[11px] text-emerald-700">
                      Đã bán {product.sold_count}
                    </p>
                  </div>
                </li>
              ))}
            </ul>
          </section>
        </div>
      </div>
    </div>
  );
}
