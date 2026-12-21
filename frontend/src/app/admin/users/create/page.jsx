import PageHeader from "@/components/admin/PageHeader";
import UserForm from "@/components/admin/users/UserForm";

export const metadata = {
  title: "Thêm thành viên mới",
};

export default function CreateUserPage() {
  return (
    <div>
      <PageHeader
        title="Thêm thành viên mới"
        description="Khởi tạo tài khoản khách hàng hoặc nhân sự quản trị mới trong hệ thống."
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Thành viên", href: "/admin/users" },
          { label: "Thêm mới" },
        ]}
        backHref="/admin/users"
        backLabel="Về danh sách thành viên"
      />
      <UserForm mode="create" />
    </div>
  );
}
