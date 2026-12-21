"use client";

import Link from "next/link";
import { useState } from "react";
import {
  AlertCircleIcon,
  CheckCircleIcon,
  CheckIcon,
  CreditCardIcon,
  MapPinIcon,
  PhoneIcon,
  PrinterIcon,
  TruckIcon,
} from "@/components/admin/Icons";
import PageHeader from "@/components/admin/PageHeader";
import StatusBadge from "@/components/admin/StatusBadge";
import Field from "@/components/ui/Field";
import { ORDER_STATUS, PAYMENT_METHODS, PAYMENT_STATUS } from "@/data/mock";
import { formatDate, formatPrice } from "@/lib/format";

const STEPS = [
  { key: "pending", label: ORDER_STATUS.pending, timeKey: "created_at" },
  { key: "confirmed", label: ORDER_STATUS.confirmed, timeKey: "updated_at" },
  { key: "shipping", label: ORDER_STATUS.shipping, timeKey: "shipped_at" },
  { key: "delivered", label: ORDER_STATUS.delivered, timeKey: "delivered_at" },
  { key: "completed", label: ORDER_STATUS.completed, timeKey: "completed_at" },
];

const SHIPPING_PROVIDERS = ["", "GHN", "GHTK", "Viettel Post", "J&T Express", "Ahamove"];

export default function OrderDetailClient({
  initialOrder,
  items,
  initialHistories,
  payment,
  customer,
}) {
  const [order, setOrder] = useState(initialOrder);
  const [histories, setHistories] = useState(initialHistories);

  // Biểu mẫu xử lý đơn
  const [nextStatus, setNextStatus] = useState(initialOrder.order_status);
  const [nextPaymentStatus, setNextPaymentStatus] = useState(initialOrder.payment_status);
  const [shippingProvider, setShippingProvider] = useState(initialOrder.shipping_provider ?? "");
  const [trackingCode, setTrackingCode] = useState(initialOrder.tracking_code ?? "");
  const [cancelReason, setCancelReason] = useState(initialOrder.cancel_reason ?? "");
  const [actionNote, setActionNote] = useState("");
  const [error, setError] = useState("");
  const [feedback, setFeedback] = useState("");

  const currentStepIndex = STEPS.findIndex((s) => s.key === order.order_status);

  function handleUpdateOrder(e) {
    e.preventDefault();
    setError("");
    setFeedback("");

    if (nextStatus === "cancelled" && !cancelReason.trim()) {
      setError("Vui lòng nhập lý do hủy đơn hàng trước khi xác nhận hủy.");
      return;
    }

    if (nextStatus === "shipping" && (!shippingProvider.trim() || !trackingCode.trim())) {
      setError("Khi chuyển sang trạng thái Đang giao, cần chọn đơn vị vận chuyển và nhập mã vận đơn.");
      return;
    }

    const nowIso = new Date().toISOString();
    const prevStatus = order.order_status;

    const updatedOrder = {
      ...order,
      order_status: nextStatus,
      payment_status: nextPaymentStatus,
      shipping_provider: shippingProvider.trim() || null,
      tracking_code: trackingCode.trim() || null,
      cancel_reason: nextStatus === "cancelled" ? cancelReason.trim() : order.cancel_reason,
      cancelled_at: nextStatus === "cancelled" ? nowIso : order.cancelled_at,
      paid_at: nextPaymentStatus === "paid" && !order.paid_at ? nowIso : order.paid_at,
      shipped_at: nextStatus === "shipping" && !order.shipped_at ? nowIso : order.shipped_at,
      delivered_at: nextStatus === "delivered" && !order.delivered_at ? nowIso : order.delivered_at,
      completed_at: nextStatus === "completed" && !order.completed_at ? nowIso : order.completed_at,
      updated_at: nowIso,
    };

    setOrder(updatedOrder);

    const historyNote =
      actionNote.trim() ||
      (nextStatus === "cancelled"
        ? `Hủy đơn: ${cancelReason.trim()}`
        : nextStatus === "shipping"
          ? `Bàn giao ${shippingProvider} (${trackingCode.trim()}).`
          : `Cập nhật trạng thái đơn sang "${ORDER_STATUS[nextStatus]}".`);

    setHistories((prev) => [
      ...prev,
      {
        id: prev.length + 100,
        order_id: order.id,
        user_id: 1,
        from_status: prevStatus,
        status: nextStatus,
        actor_role: "admin",
        note: historyNote,
        created_at: nowIso,
      },
    ]);

    setActionNote("");
    setFeedback("Đã cập nhật trạng thái xử lý đơn hàng (dữ liệu mô phỏng).");
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={`Đơn hàng ${order.order_code}`}
        description={`Đặt lúc ${formatDate(order.created_at)} · Cập nhật gần nhất ${formatDate(order.updated_at)}`}
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Đơn hàng", href: "/admin/orders" },
          { label: order.order_code },
        ]}
        backHref="/admin/orders"
        backLabel="Về danh sách đơn hàng"
        actions={
          <>
            <StatusBadge status={order.order_status} type="order" />
            <StatusBadge status={order.payment_status} type="payment" />
            <button
              type="button"
              onClick={() => window.print()}
              className="btn-outline"
            >
              <PrinterIcon className="h-4 w-4" />
              In phiếu đơn
            </button>
          </>
        }
      />

      {/* Thanh tiến trình đơn hàng hoặc cảnh báo hủy */}
      {order.order_status === "cancelled" ? (
        <section
          role="status"
          className="flex flex-wrap items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900"
        >
          <AlertCircleIcon className="mt-0.5 h-5 w-5 shrink-0 text-red-600" />
          <div className="min-w-0 flex-1">
            <p className="font-semibold">Đơn hàng đã bị hủy</p>
            <p className="mt-0.5 text-red-800">
              Lý do: <span className="font-medium">{order.cancel_reason ?? "Không ghi nhận lý do"}</span>
            </p>
            {order.cancelled_at && (
              <p className="tabular-nums mt-1 text-xs text-red-700">
                Thời điểm hủy: {formatDate(order.cancelled_at)}
              </p>
            )}
          </div>
        </section>
      ) : (
        <section aria-label="Tiến trình đơn hàng" className="admin-card p-5">
          <ol className="grid gap-4 sm:grid-cols-5">
            {STEPS.map((step, idx) => {
              const done = idx <= currentStepIndex;
              const isCurrent = idx === currentStepIndex;
              const ts = order[step.timeKey];
              return (
                <li key={step.key} className="flex items-start gap-3 sm:flex-col sm:gap-2">
                  <div className="flex items-center gap-2 sm:w-full">
                    <span
                      className={`tabular-nums flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold ${
                        done
                          ? "bg-brand text-white"
                          : "border border-slate-300 bg-white text-slate-400"
                      }`}
                    >
                      {done ? <CheckIcon className="h-3.5 w-3.5" /> : idx + 1}
                    </span>
                    {idx < STEPS.length - 1 && (
                      <span
                        aria-hidden="true"
                        className={`hidden h-0.5 flex-1 sm:block ${
                          idx < currentStepIndex ? "bg-brand" : "bg-slate-200"
                        }`}
                      />
                    )}
                  </div>
                  <div className="min-w-0">
                    <p
                      className={`text-xs font-semibold ${
                        isCurrent
                          ? "text-brand"
                          : done
                            ? "text-slate-900"
                            : "text-slate-400"
                      }`}
                    >
                      {step.label}
                    </p>
                    {done && ts && (
                      <p className="tabular-nums mt-0.5 text-[11px] text-slate-500">
                        {formatDate(ts)}
                      </p>
                    )}
                  </div>
                </li>
              );
            })}
          </ol>
        </section>
      )}

      {/* Bố cục 2 cột: Sản phẩm & Lịch sử (8 cột) | Xử lý đơn & Khách hàng (4 cột) */}
      <div className="grid gap-6 xl:grid-cols-12">
        <div className="min-w-0 space-y-6 xl:col-span-8">
          {/* Danh sách sản phẩm trong đơn */}
          <section className="admin-card overflow-hidden">
            <div className="flex items-center justify-between border-b border-slate-200 px-5 py-4">
              <h2 className="text-base font-semibold text-slate-900">
                Sản phẩm trong đơn ({items.length})
              </h2>
              {order.voucher_code && (
                <span className="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-200">
                  Áp mã: {order.voucher_code}
                </span>
              )}
            </div>

            <div className="w-full overflow-x-auto">
              <table className="w-full min-w-[540px] text-sm">
                <thead className="border-b border-slate-200 bg-slate-50/90 text-left text-xs font-semibold text-slate-600 uppercase">
                  <tr>
                    <th className="px-5 py-3">Sản phẩm</th>
                    <th className="px-4 py-3 text-right">Đơn giá</th>
                    <th className="px-4 py-3 text-center">SL</th>
                    <th className="px-5 py-3 text-right">Thành tiền</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {items.map((item) => (
                    <tr key={item.id}>
                      <td className="px-5 py-3.5">
                        <p className="font-medium text-slate-900">{item.product_name}</p>
                        <div className="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                          {item.variant_sku && (
                            <span className="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] text-slate-700">
                              SKU: {item.variant_sku}
                            </span>
                          )}
                          {item.variant_label && (
                            <span>Phân loại: {item.variant_label}</span>
                          )}
                        </div>
                      </td>
                      <td className="tabular-nums px-4 py-3.5 text-right">
                        <p className="font-medium text-slate-900">
                          {formatPrice(item.unit_price)}
                        </p>
                        {item.original_price && item.original_price > item.unit_price && (
                          <p className="text-xs text-slate-400 line-through">
                            {formatPrice(item.original_price)}
                          </p>
                        )}
                      </td>
                      <td className="tabular-nums px-4 py-3.5 text-center font-medium text-slate-800">
                        {item.quantity}
                      </td>
                      <td className="tabular-nums px-5 py-3.5 text-right font-semibold text-slate-900">
                        {formatPrice(item.line_total)}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            {/* Tổng hợp tiền hàng */}
            <div className="border-t border-slate-200 bg-slate-50/60 px-5 py-4">
              <dl className="ml-auto max-w-xs space-y-2 text-sm">
                <div className="flex justify-between text-slate-600">
                  <dt>Tạm tính</dt>
                  <dd className="tabular-nums font-medium text-slate-900">
                    {formatPrice(order.subtotal)}
                  </dd>
                </div>
                <div className="flex justify-between text-slate-600">
                  <dt>Phí vận chuyển</dt>
                  <dd className="tabular-nums font-medium text-slate-900">
                    {order.shipping_fee > 0 ? formatPrice(order.shipping_fee) : "Miễn phí"}
                  </dd>
                </div>
                <div className="flex justify-between text-slate-600">
                  <dt>
                    Giảm giá {order.voucher_code ? `(${order.voucher_code})` : ""}
                  </dt>
                  <dd className="tabular-nums font-medium text-emerald-700">
                    {order.discount_amount > 0 ? `-${formatPrice(order.discount_amount)}` : "0 ₫"}
                  </dd>
                </div>
                <div className="flex justify-between border-t border-slate-200 pt-2.5 text-base font-semibold text-slate-900">
                  <dt>Tổng thanh toán</dt>
                  <dd className="tabular-nums text-brand">{formatPrice(order.total_amount)}</dd>
                </div>
              </dl>
            </div>
          </section>

          {/* Lịch sử trạng thái đơn hàng */}
          <section className="admin-card p-5">
            <h2 className="text-base font-semibold text-slate-900">
              Lịch sử xử lý đơn ({histories.length})
            </h2>
            <p className="mt-0.5 text-xs text-slate-500">
              Nhật ký thay đổi từ bảng <code className="rounded bg-slate-100 px-1 py-0.5 text-[11px]">order_status_histories</code>.
            </p>

            {histories.length === 0 ? (
              <p className="mt-4 text-sm text-slate-500">Chưa có lịch sử cập nhật trạng thái.</p>
            ) : (
              <ol className="mt-5 space-y-4 border-l-2 border-slate-200 pl-4">
                {[...histories].reverse().map((h) => (
                  <li key={h.id} className="relative">
                    <span
                      aria-hidden="true"
                      className="absolute -left-[21px] top-1.5 h-2.5 w-2.5 rounded-full border-2 border-white bg-brand"
                    />
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <div className="flex flex-wrap items-center gap-2">
                        {h.from_status && (
                          <>
                            <StatusBadge status={h.from_status} type="order" />
                            <span className="text-xs text-slate-400">→</span>
                          </>
                        )}
                        <StatusBadge status={h.status} type="order" />
                        <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">
                          {h.actor_role === "admin"
                            ? "Quản trị viên"
                            : h.actor_role === "customer"
                              ? "Khách hàng"
                              : "Hệ thống"}
                        </span>
                      </div>
                      <time className="tabular-nums text-xs text-slate-500">
                        {formatDate(h.created_at)}
                      </time>
                    </div>
                    {h.note && <p className="mt-1.5 text-sm text-slate-700">{h.note}</p>}
                  </li>
                ))}
              </ol>
            )}
          </section>
        </div>

        {/* Cột phải (4 cột): Xử lý đơn hàng + Giao hàng + Thanh toán */}
        <div className="min-w-0 space-y-6 xl:col-span-4">
          {/* Form xử lý đơn */}
          <section className="admin-card p-5">
            <h2 className="text-base font-semibold text-slate-900">Xử lý đơn hàng</h2>
            <p className="mt-0.5 text-xs text-slate-500">
              Cập nhật trạng thái giao hàng, mã vận đơn và xác nhận thanh toán.
            </p>

            {error && (
              <div
                role="alert"
                className="mt-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-xs text-red-800"
              >
                <AlertCircleIcon className="mt-0.5 h-4 w-4 shrink-0 text-red-600" />
                <span>{error}</span>
              </div>
            )}

            {feedback && (
              <div
                role="status"
                className="mt-4 flex items-start gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-xs text-emerald-800"
              >
                <CheckCircleIcon className="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                <span>{feedback}</span>
              </div>
            )}

            <form onSubmit={handleUpdateOrder} className="mt-4 space-y-4">
              <Field label="Trạng thái đơn hàng" htmlFor="order-status-select">
                <select
                  id="order-status-select"
                  value={nextStatus}
                  onChange={(e) => setNextStatus(e.target.value)}
                  className="input"
                >
                  {Object.entries(ORDER_STATUS).map(([k, label]) => (
                    <option key={k} value={k}>
                      {label}
                    </option>
                  ))}
                </select>
              </Field>

              <Field label="Trạng thái thanh toán" htmlFor="payment-status-select">
                <select
                  id="payment-status-select"
                  value={nextPaymentStatus}
                  onChange={(e) => setNextPaymentStatus(e.target.value)}
                  className="input"
                >
                  {Object.entries(PAYMENT_STATUS).map(([k, label]) => (
                    <option key={k} value={k}>
                      {label}
                    </option>
                  ))}
                </select>
              </Field>

              <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
                <Field label="Đơn vị vận chuyển" htmlFor="shipping-provider">
                  <select
                    id="shipping-provider"
                    value={shippingProvider}
                    onChange={(e) => setShippingProvider(e.target.value)}
                    className="input"
                  >
                    <option value="">Chưa gán đơn vị</option>
                    {SHIPPING_PROVIDERS.filter(Boolean).map((p) => (
                      <option key={p} value={p}>
                        {p}
                      </option>
                    ))}
                  </select>
                </Field>

                <Field label="Mã vận đơn (tracking_code)" htmlFor="tracking-code">
                  <input
                    id="tracking-code"
                    type="text"
                    maxLength={100}
                    placeholder="VD: GHN889911"
                    value={trackingCode}
                    onChange={(e) => setTrackingCode(e.target.value)}
                    className="input tabular-nums"
                  />
                </Field>
              </div>

              {nextStatus === "cancelled" && (
                <Field label="Lý do hủy đơn" htmlFor="cancel-reason" required>
                  <input
                    id="cancel-reason"
                    type="text"
                    maxLength={255}
                    placeholder="Nhập lý do hủy đơn hàng..."
                    value={cancelReason}
                    onChange={(e) => setCancelReason(e.target.value)}
                    className="input"
                  />
                </Field>
              )}

              <Field label="Ghi chú lịch sử xử lý" htmlFor="action-note">
                <textarea
                  id="action-note"
                  rows={2}
                  maxLength={255}
                  placeholder="Ghi chú nội bộ (lưu vào order_status_histories)..."
                  value={actionNote}
                  onChange={(e) => setActionNote(e.target.value)}
                  className="input"
                />
              </Field>

              <button type="submit" className="btn w-full">
                Lưu cập nhật đơn hàng
              </button>
            </form>
          </section>

          {/* Thông tin người nhận & giao hàng */}
          <section className="admin-card p-5">
            <div className="flex items-center justify-between">
              <h2 className="text-base font-semibold text-slate-900">Thông tin giao hàng</h2>
              {customer && (
                <Link
                  href={`/admin/users/${customer.id}`}
                  className="text-xs font-medium text-brand hover:underline"
                >
                  Hồ sơ khách
                </Link>
              )}
            </div>

            <dl className="mt-4 space-y-3 text-sm">
              <div>
                <dt className="text-xs text-slate-500">Người nhận</dt>
                <dd className="mt-0.5 font-semibold text-slate-900">{order.receiver_name}</dd>
              </div>
              <div className="flex items-center gap-2 text-slate-700">
                <PhoneIcon className="h-4 w-4 shrink-0 text-slate-400" />
                <span className="tabular-nums">{order.receiver_phone}</span>
              </div>
              {order.receiver_email && (
                <div className="break-all text-xs text-slate-600">{order.receiver_email}</div>
              )}
              <div className="flex items-start gap-2 text-slate-700">
                <MapPinIcon className="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                <span className="leading-relaxed">{order.shipping_address}</span>
              </div>
              {order.note && (
                <div className="rounded-lg bg-slate-50 p-3 text-xs text-slate-700">
                  <span className="font-semibold text-slate-900">Ghi chú của khách: </span>
                  {order.note}
                </div>
              )}
            </dl>
          </section>

          {/* Thông tin thanh toán */}
          <section className="admin-card p-5">
            <div className="flex items-center gap-2">
              <CreditCardIcon className="h-4 w-4 text-slate-500" />
              <h2 className="text-base font-semibold text-slate-900">Giao dịch thanh toán</h2>
            </div>

            <dl className="mt-4 space-y-2.5 text-sm">
              <div className="flex justify-between gap-2">
                <dt className="text-slate-500">Phương thức</dt>
                <dd className="text-right font-medium text-slate-900">
                  {PAYMENT_METHODS[order.payment_method] ?? order.payment_method}
                </dd>
              </div>
              <div className="flex justify-between gap-2">
                <dt className="text-slate-500">Trạng thái</dt>
                <dd>
                  <StatusBadge status={order.payment_status} type="payment" />
                </dd>
              </div>
              {payment?.transaction_code && (
                <div className="flex justify-between gap-2">
                  <dt className="text-slate-500">Mã giao dịch</dt>
                  <dd className="font-mono text-xs font-medium text-slate-900">
                    {payment.transaction_code}
                  </dd>
                </div>
              )}
              <div className="flex justify-between gap-2">
                <dt className="text-slate-500">Số tiền</dt>
                <dd className="tabular-nums font-semibold text-slate-900">
                  {formatPrice(payment?.amount ?? order.total_amount)}
                </dd>
              </div>
              {order.paid_at && (
                <div className="flex justify-between gap-2">
                  <dt className="text-slate-500">Thanh toán lúc</dt>
                  <dd className="tabular-nums text-xs text-slate-700">
                    {formatDate(order.paid_at)}
                  </dd>
                </div>
              )}
              {order.shipping_provider && (
                <div className="flex justify-between gap-2 border-t border-slate-100 pt-2.5">
                  <dt className="inline-flex items-center gap-1 text-slate-500">
                    <TruckIcon className="h-3.5 w-3.5" />
                    Vận chuyển
                  </dt>
                  <dd className="tabular-nums text-right text-xs font-medium text-slate-900">
                    {order.shipping_provider} · {order.tracking_code}
                  </dd>
                </div>
              )}
            </dl>
          </section>
        </div>
      </div>
    </div>
  );
}
