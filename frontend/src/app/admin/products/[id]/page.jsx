import PageHeader from "@/components/admin/PageHeader";
import ProductDetail from "@/components/admin/ProductDetail";

export const metadata = { title: "Chi tiết sản phẩm" };

export default async function ProductDetailPage({ params }) {
  const { id } = await params;

  return (
    <div>
      <PageHeader title={`Chi tiết sản phẩm #${id}`} />
      <ProductDetail productId={id} />
    </div>
  );
}
