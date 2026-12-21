import { notFound } from "next/navigation";
import OrderDetailClient from "@/components/admin/orders/OrderDetailClient";
import {
  getOrderHistories,
  getOrderItems,
  getOrderPayment,
  getUserById,
  orders,
} from "@/data/mock";

export async function generateMetadata({ params }) {
  const { id } = await params;
  const order = orders.find((o) => o.id === Number(id));
  return {
    title: order ? `Đơn hàng ${order.order_code}` : "Chi tiết đơn hàng",
  };
}

export default async function AdminOrderDetailPage({ params }) {
  const { id } = await params;
  const order = orders.find((o) => o.id === Number(id));

  if (!order) {
    notFound();
  }

  const items = getOrderItems(order.id);
  const histories = getOrderHistories(order.id);
  const payment = getOrderPayment(order.id);
  const customer = order.user_id ? getUserById(order.user_id) ?? null : null;

  return (
    <OrderDetailClient
      initialOrder={order}
      items={items}
      initialHistories={histories}
      payment={payment}
      customer={customer}
    />
  );
}
