import { contacts } from "@/data/mock";
import { formatDate } from "@/lib/format";
import PageHeader from "@/components/admin/PageHeader";
import SearchForm from "@/components/admin/SearchForm";
import StatusBadge from "@/components/admin/StatusBadge";
import Table from "@/components/admin/Table";

export const metadata = { title: "Quản lý liên hệ" };

export default async function AdminContactsPage({ searchParams }) {
  const { q = "", status = "" } = await searchParams;
  const list = contacts
    .filter((c) =>
      `${c.name} ${c.email} ${c.subject}`
        .toLowerCase()
        .includes(q.toLowerCase())
    )
    .filter((c) => status === "" || c.status === status);

  return (
    <div>
      <PageHeader title="Quản lý liên hệ" />
      <SearchForm
        action="/admin/contacts"
        defaultValue={q}
        placeholder="Tên, email, tiêu đề..."
      >
        <select name="status" defaultValue={status} className="input max-w-48">
          <option value="">Tất cả</option>
          <option value="pending">Chưa xử lý</option>
          <option value="replied">Đã phản hồi</option>
        </select>
      </SearchForm>

      <Table
        headers={["Ngày gửi", "Người gửi", "Tiêu đề", "Nội dung", "Trạng thái"]}
      >
        {list.map((c) => (
          <tr key={c.id}>
            <td className="whitespace-nowrap">{formatDate(c.created_at)}</td>
            <td>
              <b>{c.name}</b>
              <br />
              <span className="text-xs text-gray-500">{c.email}</span>
            </td>
            <td>{c.subject}</td>
            <td className="max-w-xs truncate">{c.message}</td>
            <td>
              <StatusBadge status={c.status} type="contact" />
            </td>
          </tr>
        ))}
      </Table>
    </div>
  );
}
