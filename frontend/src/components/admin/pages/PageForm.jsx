import DataForm from "@/components/admin/shared/DataForm";
export default function PageForm(props) { return <DataForm {...props} fields={[["title", "Tiêu đề"], ["slug", "Slug"], ["content", "Nội dung"]]} />; }
