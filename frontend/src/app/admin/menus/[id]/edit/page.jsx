import { notFound } from "next/navigation";
import MenuForm from "@/components/admin/menus/MenuForm";
import PageHeader from "@/components/admin/PageHeader";
import { menus } from "@/data/mock";

export async function generateMetadata({ params }) {
  const { id } = await params;
  const menu = menus.find((m) => m.id === Number(id));
  return {
    title: menu ? `Sửa menu: ${menu.name}` : "Chỉnh sửa menu",
  };
}

export default async function EditMenuPage({ params }) {
  const { id } = await params;
  const menu = menus.find((m) => m.id === Number(id));

  if (!menu) {
    notFound();
  }

  return (
    <div>
      <PageHeader
        title={`Chỉnh sửa menu: ${menu.name}`}
        description={`Cập nhật tên, đường dẫn và thứ tự hiển thị mục #${menu.id}.`}
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Menu điều hướng", href: `/admin/menus?position=${menu.position}` },
          { label: menu.name },
        ]}
        backHref={`/admin/menus?position=${menu.position}`}
        backLabel="Về danh sách menu"
      />
      <MenuForm initialMenu={menu} allMenus={menus} mode="edit" />
    </div>
  );
}
