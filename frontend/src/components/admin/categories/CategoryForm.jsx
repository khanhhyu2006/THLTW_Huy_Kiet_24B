import DataForm from "@/components/admin/shared/DataForm";
export default function CategoryForm(props) { return <DataForm {...props} fields={[["name", "Tên danh mục"], ["slug", "Slug"], ["parent_id", "Danh mục cha"], ["image", "Ảnh"], ["description", "Mô tả"], ["sort_order", "Thứ tự"]]} />; }
