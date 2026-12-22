import DataForm from "@/components/admin/shared/DataForm";
export default function PostForm(props) { return <DataForm {...props} fields={[["title", "Tiêu đề"], ["slug", "Slug"], ["excerpt", "Mô tả ngắn"], ["content", "Nội dung"]]} />; }
