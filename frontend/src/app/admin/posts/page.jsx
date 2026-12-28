import Link from "next/link";
import { posts, getTopicName } from "@/data/mock";
import { formatDate } from "@/lib/format";
import PageHeader from "@/components/admin/PageHeader";
import SearchForm from "@/components/admin/SearchForm";
import StatusBadge from "@/components/admin/StatusBadge";
import Table from "@/components/admin/Table";

export const metadata = { title: "Quản lý bài viết" };

export default async function AdminPostsPage({ searchParams }) {
  const { q = "" } = await searchParams;
  const list = posts.filter((p) =>
    p.title.toLowerCase().includes(q.toLowerCase())
  );

  return (
    <div>
      <PageHeader
        title="Quản lý bài viết"
        actionHref="/admin/posts/create"
        actionLabel="+ Viết bài"
      />
      <SearchForm
        action="/admin/posts"
        defaultValue={q}
        placeholder="Tiêu đề bài viết..."
      />

      <Table
        headers={[
          "ID",
          "Tiêu đề",
          "Chủ đề",
          "Ngày đăng",
          "Lượt xem",
          "Trạng thái",
          "Thao tác",
        ]}
      >
        {list.map((p) => (
          <tr key={p.id}>
            <td>{p.id}</td>
            <td className="font-medium">{p.title}</td>
            <td>{getTopicName(p.topic_id)}</td>
            <td>
              {p.published_at ? (
                formatDate(p.published_at)
              ) : (
                <i className="text-gray-400">Bản nháp</i>
              )}
            </td>
            <td>{p.views}</td>
            <td>
              <StatusBadge status={p.status} />
            </td>
            <td className="space-x-3 whitespace-nowrap">
              <Link
                href={`/admin/posts/${p.id}/edit`}
                className="text-brand"
              >
                Sửa
              </Link>
              <button className="text-accent">Xóa</button>
            </td>
          </tr>
        ))}
      </Table>
    </div>
  );
}
