import DataForm from "@/components/admin/shared/DataForm";
export default function PostCategoryForm(props) { return <DataForm {...props} fields={[["name", "Tên chủ đề"], ["slug", "Slug"], ["description", "Mô tả"]]} />; }
