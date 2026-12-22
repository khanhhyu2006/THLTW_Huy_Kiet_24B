import DataForm from "@/components/admin/shared/DataForm";
export default function BrandForm(props) { return <DataForm {...props} fields={[["name", "Tên thương hiệu"], ["slug", "Slug"], ["logo", "Logo"], ["origin", "Xuất xứ"], ["description", "Mô tả"], ["sort_order", "Thứ tự"]]} />; }
