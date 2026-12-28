import Link from "next/link";
import { notFound } from "next/navigation";
import { orders, getOrderItems, ORDER_STATUS } from "@/data/mock";
import { formatPrice, formatDate } from "@/lib/format";
import PageHeader from "@/components/admin/PageHeader";
import StatusBadge from "@/components/admin/StatusBadge";
import Table from "@/components/admin/Table";

export const metadata = { title: "Chi tiết đơn hàng" };

const STATUS_KEYS = Object.keys(ORDER_STATUS);

export default async function AdminOrderDetailPage({ params }) {
  const { id } = await params;
  const order = orders.find((o) => o.id === Number(id));
  if (!order) notFound();

  const items = getOrderItems(order.id);
  const done =
    order.order_status === "completed" || order.order_status === "cancelled";
  const currentIdx = STATUS_KEYS.indexOf(order.order_status);
  const nextStatuses = STATUS_KEYS.slice(currentIdx + 1);

  return (
    <div className="space-y-6">
      <PageHeader title={`Đơn hàng ${order.order_code}`} />

      <div className="grid gap-6 lg:grid-cols-[1fr_320px]">
        <section className="space-y-4">
          <Table headers={["Sản phẩm", "Đơn giá", "SL", "Thành tiền"]}>
            {items.map((i) => (
              <tr key={i.id}>
                <td className="font-medium">
                  {i.product_name}
                  {i.variant_label && (
                    <span className="block text-xs text-gray-500">
                      {i.variant_label}
                    </span>
                  )}
                </td>
                <td>{formatPrice(i.unit_price)}</td>
                <td>{i.quantity}</td>
                <td>{formatPrice(i.line_total)}</td>
              </tr>
            ))}
          </Table>
          <p className="text-right text-lg">
            Tổng cộng:{" "}
            <b className="text-accent">{formatPrice(order.total_amount)}</b>
          </p>
        </section>

        <aside className="space-y-4">
          <div className="space-y-1 rounded-lg border bg-white p-4 text-sm">
            <p className="font-semibold">Người nhận</p>
            <p>
              {order.receiver_name} – {order.receiver_phone}
            </p>
            <p>Ngày đặt: {formatDate(order.created_at)}</p>
            <p>
              Thanh toán:{" "}
              <span className="uppercase">{order.payment_method}</span>
            </p>
            <p>
              Trạng thái:{" "}
              <StatusBadge status={order.order_status} type="order" />
            </p>
          </div>

          {!done && (
            <div className="space-y-3 rounded-lg border bg-white p-4 text-sm">
              <p className="font-semibold">Xử lý đơn hàng</p>
              <select defaultValue={nextStatuses[0] ?? ""} className="input">
                {nextStatuses.map((key) => (
                  <option key={key} value={key}>
                    {ORDER_STATUS[key]}
                  </option>
                ))}
              </select>
              <input
                placeholder="Ghi chú (không bắt buộc)"
                className="input"
              />
              <button className="btn w-full">Cập nhật trạng thái</button>
            </div>
          )}

          <Link href="/admin/orders" className="btn-outline w-full">
            ← Danh sách đơn hàng
          </Link>
        </aside>
      </div>
    </div>
  );
}
