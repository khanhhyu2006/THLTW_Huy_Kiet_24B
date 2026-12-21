import Link from "next/link";
import { PlusIcon } from "@/components/admin/Icons";
import MenusManagerClient from "@/components/admin/menus/MenusManagerClient";
import PageHeader from "@/components/admin/PageHeader";
import { menus } from "@/data/mock";

export const metadata = {
  title: "Quản lý menu điều hướng",
};

export default async function AdminMenusPage({ searchParams }) {
  const sp = await searchParams;
  const position = sp?.position === "footer" ? "footer" : "header";

  return (
    <div className="space-y-6">
      <PageHeader
        title="Quản lý menu điều hướng"
        description="Sắp xếp các liên kết trên thanh điều hướng đầu trang (Header) và chân trang (Footer)."
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Menu điều hướng" },
        ]}
        actions={
          <Link href={`/admin/menus/create?position=${position}`} className="btn">
            <PlusIcon className="h-4 w-4" />
            Thêm mục menu
          </Link>
        }
      />

      <MenusManagerClient initialMenus={menus} initialPosition={position} />
    </div>
  );
}
