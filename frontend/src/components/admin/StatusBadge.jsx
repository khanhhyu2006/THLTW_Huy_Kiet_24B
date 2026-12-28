import {
  CONTACT_STATUS,
  ORDER_STATUS,
  PAYMENT_STATUS,
  STOCK_TYPE,
} from "@/data/mock";

const orderStyles = {
  pending: {
    badge: "bg-amber-50 text-amber-800 ring-amber-200",
    dot: "bg-amber-500",
  },
  confirmed: {
    badge: "bg-blue-50 text-blue-800 ring-blue-200",
    dot: "bg-blue-500",
  },
  shipping: {
    badge: "bg-indigo-50 text-indigo-800 ring-indigo-200",
    dot: "bg-indigo-500",
  },
  delivered: {
    badge: "bg-teal-50 text-teal-800 ring-teal-200",
    dot: "bg-teal-500",
  },
  completed: {
    badge: "bg-emerald-50 text-emerald-800 ring-emerald-200",
    dot: "bg-emerald-500",
  },
  cancelled: {
    badge: "bg-red-50 text-red-800 ring-red-200",
    dot: "bg-red-500",
  },
};

const paymentStyles = {
  pending: {
    badge: "bg-amber-50 text-amber-800 ring-amber-200",
    dot: "bg-amber-500",
  },
  unpaid: {
    badge: "bg-amber-50 text-amber-800 ring-amber-200",
    dot: "bg-amber-500",
  },
  paid: {
    badge: "bg-emerald-50 text-emerald-800 ring-emerald-200",
    dot: "bg-emerald-500",
  },
  refunded: {
    badge: "bg-purple-50 text-purple-800 ring-purple-200",
    dot: "bg-purple-500",
  },
  failed: { badge: "bg-red-50 text-red-800 ring-red-200", dot: "bg-red-500" },
};

const contactStyles = {
  pending: {
    badge: "bg-amber-50 text-amber-800 ring-amber-200",
    dot: "bg-amber-500",
  },
  replied: {
    badge: "bg-emerald-50 text-emerald-800 ring-emerald-200",
    dot: "bg-emerald-500",
  },
};

const stockStyles = {
  import: {
    badge: "bg-emerald-50 text-emerald-800 ring-emerald-200",
    dot: "bg-emerald-500",
  },
  export: {
    badge: "bg-amber-50 text-amber-800 ring-amber-200",
    dot: "bg-amber-500",
  },
};

const roleStyles = {
  admin: {
    label: "Quản trị viên",
    badge: "bg-blue-50 text-blue-800 ring-blue-200",
    dot: "bg-blue-600",
  },
  customer: {
    label: "Khách hàng",
    badge: "bg-slate-100 text-slate-700 ring-slate-200",
    dot: "bg-slate-400",
  },
};

const voucherStyles = {
  active: {
    label: "Đang áp dụng",
    badge: "bg-emerald-50 text-emerald-800 ring-emerald-200",
    dot: "bg-emerald-500",
  },
  scheduled: {
    label: "Sắp diễn ra",
    badge: "bg-blue-50 text-blue-800 ring-blue-200",
    dot: "bg-blue-500",
  },
  expired: {
    label: "Đã hết hạn",
    badge: "bg-slate-100 text-slate-600 ring-slate-200",
    dot: "bg-slate-400",
  },
  paused: {
    label: "Tạm dừng",
    badge: "bg-amber-50 text-amber-800 ring-amber-200",
    dot: "bg-amber-500",
  },
};

const activeStyle = {
  badge: "bg-emerald-50 text-emerald-800 ring-emerald-200",
  dot: "bg-emerald-500",
};
const inactiveStyle = {
  badge: "bg-slate-100 text-slate-600 ring-slate-200",
  dot: "bg-slate-400",
};
const lockedStyle = {
  badge: "bg-red-50 text-red-800 ring-red-200",
  dot: "bg-red-500",
};

// type: "order" | "payment" | "contact" | "stock" | "role" | "account" | "voucher"
// mặc định: Hiện / Ẩn (status hoặc is_active 1/0)
export default function StatusBadge({ status, type }) {
  let label;
  let style;

  if (type === "order") {
    label = ORDER_STATUS[status] ?? status;
    style = orderStyles[status] ?? inactiveStyle;
  } else if (type === "payment") {
    label = PAYMENT_STATUS[status] ?? status;
    style = paymentStyles[status] ?? inactiveStyle;
  } else if (type === "contact") {
    label = CONTACT_STATUS[status] ?? status;
    style = contactStyles[status] ?? inactiveStyle;
  } else if (type === "stock") {
    label = STOCK_TYPE[status] ?? status;
    style = stockStyles[status] ?? inactiveStyle;
  } else if (type === "role") {
    const found = roleStyles[status];
    label = found?.label ?? status;
    style = found ?? inactiveStyle;
  } else if (type === "account") {
    const isActive = status === 1 || status === true;
    label = isActive ? "Hoạt động" : "Đã khóa";
    style = isActive ? activeStyle : lockedStyle;
  } else if (type === "voucher") {
    const found = voucherStyles[status];
    label = found?.label ?? status;
    style = found ?? inactiveStyle;
  } else {
    const isVisible = status === 1 || status === true;
    label = isVisible ? "Hiển thị" : "Ẩn";
    style = isVisible ? activeStyle : inactiveStyle;
  }

  return (
    <span
      className={`inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ${style.badge}`}
    >
      <span
        className={`h-1.5 w-1.5 rounded-full ${style.dot}`}
        aria-hidden="true"
      />
      {label}
    </span>
  );
}
