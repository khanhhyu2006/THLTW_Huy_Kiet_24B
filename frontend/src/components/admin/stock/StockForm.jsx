import DataForm from "@/components/admin/shared/DataForm";
export default function StockForm(props) { return <DataForm {...props} fields={[["code", "Mã phiếu"], ["type", "Loại"], ["supplier_name", "Nhà cung cấp"], ["total_amount", "Tổng tiền"]]} />; }
