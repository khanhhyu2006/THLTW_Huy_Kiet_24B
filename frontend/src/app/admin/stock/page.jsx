import { stockTransactions, getUserById } from "@/data/mock";
import { formatPrice, formatDate } from "@/lib/format";
import PageHeader from "@/components/admin/PageHeader";
import StatusBadge from "@/components/admin/StatusBadge";
import Table from "@/components/admin/Table";

export const metadata = { title: "Kho hàng" };

export default function AdminStockPage() {
  return (
    <div>
      <PageHeader
        title="Lịch sử nhập / xuất kho"
        actionHref="/admin/stock/create"
        actionLabel="+ Lập phiếu"
      />
      <Table
        headers={[
          "Mã phiếu",
          "Loại",
          "Nhà cung cấp / Lý do",
          "Tổng tiền",
          "Người lập",
          "Ngày lập",
        ]}
      >
        {stockTransactions.map((r) => (
          <tr key={r.id}>
            <td className="font-mono font-semibold">{r.code}</td>
            <td>
              <StatusBadge status={r.type} type="stock" />
            </td>
            <td>{r.supplier_name ?? r.reason}</td>
            <td>{formatPrice(r.total_amount)}</td>
            <td>{getUserById(r.user_id)?.name ?? "Admin"}</td>
            <td>{formatDate(r.created_at)}</td>
          </tr>
        ))}
      </Table>
    </div>
  );
}
