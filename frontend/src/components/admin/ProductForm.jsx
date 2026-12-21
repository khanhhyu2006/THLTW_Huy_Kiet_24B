"use client";

export default function ProductForm({ value = {}, onChange }) {
  const fields = [["name", "Tên sản phẩm"], ["sku", "SKU"], ["price", "Giá"], ["quantity", "Số lượng"], ["short_description", "Mô tả ngắn"]];
  return <div className="grid gap-4 sm:grid-cols-2">{fields.map(([key, label]) => <label className={key === "short_description" ? "sm:col-span-2" : ""} key={key}><span className="mb-1 block text-sm font-medium">{label}</span>{key === "short_description" ? <textarea className="input min-h-24" value={value[key] ?? ""} onChange={(e) => onChange({ ...value, [key]: e.target.value })} /> : <input className="input" value={value[key] ?? ""} onChange={(e) => onChange({ ...value, [key]: e.target.value })} />}</label>)}</div>;
}
