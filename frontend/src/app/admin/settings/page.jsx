import PageHeader from "@/components/admin/PageHeader";
import SettingsForm from "@/components/admin/settings/SettingsForm";
import { settings } from "@/data/mock";

export const metadata = {
  title: "Cấu hình website",
};

export default function AdminSettingsPage() {
  return (
    <div>
      <PageHeader
        title="Cấu hình website"
        description="Quản lý thông tin thương hiệu, liên hệ, kênh mạng xã hội và thẻ SEO mặc định."
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Cấu hình website" },
        ]}
      />
      <SettingsForm initialSettings={settings} />
    </div>
  );
}
