import {
  CONTACT_STATUS,
  ORDER_STATUS,
  PAYMENT_STATUS,
  STOCK_TYPE,
} from "@/data/mock";

const orderColors = {
  pending: "bg-yellow-100 text-yellow-700",
  confirmed: "bg-blue-100 text-blue-700",
  shipping: "bg-indigo-100 text-indigo-700",
  delivered: "bg-teal-100 text-teal-700",
  completed: "bg-green-100 text-green-700",
  cancelled: "bg-red-100 text-red-700",
};

const paymentColors = {
  pending: "bg-yellow-100 text-yellow-700",
  unpaid: "bg-yellow-100 text-yellow-700",
  paid: "bg-green-100 text-green-700",
  refunded: "bg-purple-100 text-purple-700",
  failed: "bg-red-100 text-red-700",
};

const contactColors = {
  pending: "bg-yellow-100 text-yellow-700",
  replied: "bg-green-100 text-green-700",
};

const stockColors = {
  import: "bg-green-100 text-green-700",
  export: "bg-yellow-100 text-yellow-700",
};

const activeColor = "bg-green-100 text-green-700";
const inactiveColor = "bg-gray-200 text-gray-600";

// type: "order" | "payment" | "contact" | "stock"; mặc định: Hiện / Ẩn (status hoặc is_active 1/0)
export default function StatusBadge({ status, type }) {
  let label;
  let color;

  if (type === "order") {
    label = ORDER_STATUS[status] ?? status;
    color = orderColors[status] ?? inactiveColor;
  } else if (type === "payment") {
    label = PAYMENT_STATUS[status] ?? status;
    color = paymentColors[status] ?? inactiveColor;
  } else if (type === "contact") {
    label = CONTACT_STATUS[status] ?? status;
    color = contactColors[status] ?? inactiveColor;
  } else if (type === "stock") {
    label = STOCK_TYPE[status] ?? status;
    color = stockColors[status] ?? inactiveColor;
  } else {
    const isVisible = status === 1 || status === true;
    label = isVisible ? "Hiển thị" : "Ẩn";
    color = isVisible ? activeColor : inactiveColor;
  }

  return (
    <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${color}`}>
      {label}
    </span>
  );
}
