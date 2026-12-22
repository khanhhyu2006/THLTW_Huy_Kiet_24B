import DataForm from "@/components/admin/shared/DataForm";
export default function BannerForm(props) { return <DataForm {...props} fields={[["title", "Tiêu đề"], ["image", "Ảnh"], ["link", "Liên kết"], ["sort_order", "Thứ tự"]]} />; }
