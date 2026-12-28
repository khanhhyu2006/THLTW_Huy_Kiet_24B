import { vouchers } from "@/data/mock";
import { formatPrice, formatDate } from "@/lib/format";
import PageHeader from "@/components/admin/PageHeader";
import Table from "@/components/admin/Table";

export const metadata = { title: "Quản lý khuyến mãi" };

// Tình trạng của mã tại thời điểm hiện tại
function stateOf(v) {
  const now = new Date();
  if (v.is_active !== 1) return ["Tạm tắt", "bg-red-100 text-red-700"];
  if (now < new Date(v.start_date)) {
    return ["Sắp diễn ra", "bg-blue-100 text-blue-700"];
  }
  if (
    now > new Date(v.end_date) ||
    (v.usage_limit && v.used_count >= v.usage_limit)
  ) {
    return ["Hết hạn", "bg-gray-200 text-gray-600"];
  }
  return ["Đang chạy", "bg-green-100 text-green-700"];
}

export default function AdminPromotionsPage() {
  return (
    <div>
      <PageHeader
        title="Quản lý khuyến mãi"
        actionHref="/admin/promotions/create"
        actionLabel="+ Thêm mã"
      />
      <Table
        headers={[
          "Mã",
          "Tên chương trình",
          "Mức giảm",
          "Đơn tối thiểu",
          "Đã dùng",
          "Thời gian",
          "Tình trạng",
        ]}
      >
        {vouchers.map((v) => {
          const [label, color] = stateOf(v);
          return (
            <tr key={v.id}>
              <td className="font-mono font-semibold">{v.code}</td>
              <td>{v.name}</td>
              <td>
                {v.discount_type === "percent"
                  ? `${v.discount_value}%`
                  : formatPrice(v.discount_value)}
              </td>
              <td>{formatPrice(v.min_order_value)}</td>
              <td>
                {v.used_count}/{v.usage_limit ?? "∞"}
              </td>
              <td className="whitespace-nowrap text-xs">
                {formatDate(v.start_date)}
                <br />
                {formatDate(v.end_date)}
              </td>
              <td>
                <span className={`rounded-full px-2 py-0.5 text-xs ${color}`}>
                  {label}
                </span>
              </td>
            </tr>
          );
        })}
      </Table>
    </div>
  );
}
