import { notFound } from "next/navigation";
import PageHeader from "@/components/admin/PageHeader";
import UserForm from "@/components/admin/users/UserForm";
import { getUserById } from "@/data/mock";

export async function generateMetadata({ params }) {
  const { id } = await params;
  const user = getUserById(id);
  return {
    title: user ? `Chỉnh sửa: ${user.name}` : "Chỉnh sửa thành viên",
  };
}

export default async function EditUserPage({ params }) {
  const { id } = await params;
  const user = getUserById(id);

  if (!user) {
    notFound();
  }

  return (
    <div>
      <PageHeader
        title={`Chỉnh sửa: ${user.name}`}
        description={`Cập nhật thông tin cá nhân, vai trò và trạng thái tài khoản #${user.id}.`}
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Thành viên", href: "/admin/users" },
          { label: user.name, href: `/admin/users/${user.id}` },
          { label: "Chỉnh sửa" },
        ]}
        backHref={`/admin/users/${user.id}`}
        backLabel="Quay lại hồ sơ"
      />
      <UserForm initialUser={user} mode="edit" />
    </div>
  );
}
