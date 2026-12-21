import PageHeader from "@/components/admin/PageHeader";
import PromotionForm from "@/components/admin/promotions/PromotionForm";

export const metadata = {
  title: "Tạo mã khuyến mãi",
};

export default function CreatePromotionPage() {
  return (
    <div>
      <PageHeader
        title="Tạo mã khuyến mãi mới"
        description="Thiết lập thông tin mã voucher, quy tắc giảm giá và thời hạn sử dụng."
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Khuyến mãi", href: "/admin/promotions" },
          { label: "Tạo mới" },
        ]}
        backHref="/admin/promotions"
        backLabel="Về danh sách khuyến mãi"
      />
      <PromotionForm mode="create" />
    </div>
  );
}
