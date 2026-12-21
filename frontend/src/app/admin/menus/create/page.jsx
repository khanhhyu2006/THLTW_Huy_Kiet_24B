import MenuForm from "@/components/admin/menus/MenuForm";
import PageHeader from "@/components/admin/PageHeader";
import { menus } from "@/data/mock";

export const metadata = {
  title: "Thêm mục menu mới",
};

export default async function CreateMenuPage({ searchParams }) {
  const sp = await searchParams;
  const defaultPosition = sp?.position === "footer" ? "footer" : "header";

  return (
    <div>
      <PageHeader
        title="Thêm mục menu mới"
        description="Tạo liên kết điều hướng mới cho Header hoặc Footer của cửa hàng."
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Menu điều hướng", href: `/admin/menus?position=${defaultPosition}` },
          { label: "Thêm mới" },
        ]}
        backHref={`/admin/menus?position=${defaultPosition}`}
        backLabel="Về danh sách menu"
      />
      <MenuForm defaultPosition={defaultPosition} allMenus={menus} mode="create" />
    </div>
  );
}
