import { notFound } from "next/navigation";
import PageHeader from "@/components/admin/PageHeader";
import PromotionForm from "@/components/admin/promotions/PromotionForm";
import { getUserById, orders, voucherUsages, vouchers } from "@/data/mock";

export async function generateMetadata({ params }) {
  const { id } = await params;
  const voucher = vouchers.find((v) => v.id === Number(id));
  return {
    title: voucher ? `Sửa mã ${voucher.code}` : "Chỉnh sửa khuyến mãi",
  };
}

export default async function EditPromotionPage({ params }) {
  const { id } = await params;
  const voucher = vouchers.find((v) => v.id === Number(id));

  if (!voucher) {
    notFound();
  }

  const usages = voucherUsages
    .filter((u) => u.voucher_id === voucher.id)
    .map((u) => {
      const order = orders.find((o) => o.id === u.order_id);
      const user = u.user_id ? getUserById(u.user_id) : null;
      return {
        ...u,
        order_code: order?.order_code ?? `Đơn #${u.order_id}`,
        user_name: user?.name ?? "Khách vãng lai",
      };
    });

  return (
    <div>
      <PageHeader
        title={`Chỉnh sửa mã ${voucher.code}`}
        description={voucher.name ?? "Cập nhật thông tin và điều kiện áp dụng mã khuyến mãi."}
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Khuyến mãi", href: "/admin/promotions" },
          { label: voucher.code },
        ]}
        backHref="/admin/promotions"
        backLabel="Về danh sách khuyến mãi"
      />
      <PromotionForm initialVoucher={voucher} mode="edit" usages={usages} />
    </div>
  );
}
