import { users } from "@/data/mock";
import { paginate } from "@/lib/paginate";
import { formatDate } from "@/lib/format";
import PageHeader from "@/components/admin/PageHeader";
import SearchForm from "@/components/admin/SearchForm";
import Table from "@/components/admin/Table";
import Pagination from "@/components/ui/Pagination";

export const metadata = { title: "Quản lý thành viên" };

export default async function AdminUsersPage({ searchParams }) {
  const { q = "", page } = await searchParams;
  const filtered = users.filter((u) =>
    `${u.name} ${u.email} ${u.phone ?? ""}`
      .toLowerCase()
      .includes(q.toLowerCase())
  );
  const { data, meta } = paginate(filtered, page, 5);

  return (
    <div>
      <PageHeader title="Quản lý thành viên" />
      <SearchForm
        action="/admin/users"
        defaultValue={q}
        placeholder="Tên, email, SĐT..."
      />

      <Table
        headers={[
          "ID",
          "Họ tên",
          "Email",
          "Điện thoại",
          "Ngày đăng ký",
          "Trạng thái",
          "Thao tác",
        ]}
      >
        {data.map((u) => (
          <tr key={u.id}>
            <td>{u.id}</td>
            <td className="font-medium">{u.name}</td>
            <td>{u.email}</td>
            <td>{u.phone ?? "—"}</td>
            <td>{formatDate(u.created_at)}</td>
            <td>
              <span
                className={`rounded-full px-2 py-0.5 text-xs ${
                  u.status === 1
                    ? "bg-green-100 text-green-700"
                    : "bg-red-100 text-red-700"
                }`}
              >
                {u.status === 1 ? "Hoạt động" : "Bị khóa"}
              </span>
            </td>
            <td>
              <button className="text-brand">
                {u.status === 1 ? "Khóa" : "Mở khóa"}
              </button>
            </td>
          </tr>
        ))}
      </Table>

      <Pagination
        meta={meta}
        basePath="/admin/users"
        query={q ? { q } : {}}
      />
    </div>
  );
}
