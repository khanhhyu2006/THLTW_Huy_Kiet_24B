"use client";

import Link from "next/link";
import { useMemo, useState } from "react";
import { usePathname } from "next/navigation";
import { banners, brands, categories, pages, topics, posts, products, stockTransactions } from "@/data/mock";
import { formatDate, formatPrice } from "@/lib/format";
import ProductForm from "@/components/admin/ProductForm";

const data = { products, categories, brands, stock: stockTransactions, "post-categories": topics, posts, pages, banners };
const names = { products: "Sản phẩm", categories: "Danh mục", brands: "Thương hiệu", stock: "Nhập xuất kho", "post-categories": "Chủ đề bài viết", posts: "Bài viết", pages: "Trang đơn", banners: "Banner" };
const columns = {
  products: [["sku", "SKU"], ["name", "Tên sản phẩm"], ["price", "Giá"], ["quantity", "Kho"], ["status", "Trạng thái"]],
  stock: [["code", "Mã phiếu"], ["type", "Loại"], ["supplier", "Nhà cung cấp"], ["total_amount", "Tổng tiền"], ["created_at", "Ngày tạo"]],
  posts: [["title", "Tiêu đề"], ["view_count", "Lượt xem"], ["status", "Trạng thái"], ["published_at", "Ngày đăng"]],
  contacts: [["full_name", "Họ tên"], ["email", "Email"], ["phone", "Điện thoại"], ["status", "Trạng thái"]],
  users: [["name", "Họ tên"], ["email", "Email"], ["role", "Vai trò"], ["status", "Trạng thái"]],
  default: [["name", "Tên"], ["slug", "Slug"], ["status", "Trạng thái"]],
};
const nav = [["/admin/products", "Sản phẩm", "products"], ["/admin/categories", "Danh mục", "categories"], ["/admin/brands", "Thương hiệu", "brands"], ["/admin/stock", "Nhập xuất kho", "stock"], ["/admin/post-categories", "Chủ đề bài viết", "post-categories"], ["/admin/posts", "Bài viết", "posts"], ["/admin/pages", "Trang đơn", "pages"], ["/admin/banners", "Banner", "banners"]];

function display(row, key) {
  if (key === "price" || key === "total_amount") return formatPrice(row[key] || 0);
  if (key === "status") return row[key] ? "Đang hiển thị" : "Đang ẩn";
  if (key === "type") return row[key] === "in" ? "Nhập kho" : "Xuất kho";
  if (key.endsWith("_at") && row[key]) return formatDate(row[key]);
  return row[key] ?? "-";
}

export default function PagePlaceholder({ title, kind, form = false }) {
  const pathname = usePathname();
  const [rows, setRows] = useState(data[kind] || []);
  const [query, setQuery] = useState("");
  const [perPage, setPerPage] = useState(10);
  const [page, setPage] = useState(1);
  const [editing, setEditing] = useState(null);
  const [showForm, setShowForm] = useState(form);
  const fields = columns[kind] || columns.default;
  const filtered = useMemo(() => rows.filter((row) => JSON.stringify(row).toLowerCase().includes(query.toLowerCase())), [rows, query]);
  const pageCount = Math.max(1, Math.ceil(filtered.length / perPage));
  const current = filtered.slice((page - 1) * perPage, page * perPage);
  const save = (payload) => { setRows((old) => editing ? old.map((x) => x.id === editing.id ? { ...x, ...payload } : x) : [{ id: Date.now(), status: 1, ...payload }, ...old]); setEditing(null); setShowForm(false); };
  const remove = (id) => { if (window.confirm("Bạn có chắc muốn xóa bản ghi này không?")) setRows((old) => old.filter((x) => x.id !== id)); };

  return <div className="min-h-screen bg-slate-100 text-slate-800"><aside className="fixed inset-y-0 left-0 hidden w-64 bg-slate-950 p-5 text-white lg:block"><div className="mb-8 text-xl font-bold">E-Shop Admin</div><div className="mb-3 text-xs uppercase tracking-wider text-slate-500">Quản trị hệ thống</div>{nav.map(([href, label, key]) => <Link key={key} href={href} className={`mb-1 block rounded-lg px-3 py-2 text-sm ${pathname === href || pathname.startsWith(`${href}/`) ? "bg-blue-600" : "text-slate-300 hover:bg-slate-800"}`}>{label}</Link>)}</aside><main className="lg:pl-64"><header className="flex h-16 items-center justify-between border-b bg-white px-6"><div className="font-semibold">{names[kind]}</div><div className="text-sm text-slate-500">Quản trị viên ▾</div></header><section className="p-6"><div className="mb-6 flex items-end justify-between"><div><div className="text-sm text-blue-600">Dashboard / {names[kind]}</div><h1 className="mt-1 text-2xl font-bold">{title}</h1><p className="mt-1 text-sm text-slate-500">Dữ liệu mẫu, thao tác chỉ ở giao diện.</p></div><button className="btn" onClick={() => { setEditing(null); setShowForm(true); }}>+ Thêm mới</button></div><div className="mb-4 flex flex-wrap gap-3 rounded-xl border bg-white p-4 shadow-sm"><input className="input max-w-sm" placeholder={`Tìm trong ${names[kind].toLowerCase()}...`} value={query} onChange={(e) => { setQuery(e.target.value); setPage(1); }} />{kind === "products" && <select className="input max-w-36" value={perPage} onChange={(e) => { setPerPage(Number(e.target.value)); setPage(1); }}><option value="5">5 / trang</option><option value="10">10 / trang</option><option value="20">20 / trang</option></select>}</div><div className="overflow-x-auto rounded-xl border bg-white shadow-sm"><table className="w-full text-sm"><thead className="bg-slate-50"><tr>{fields.map(([, label]) => <th className="px-4 py-3 text-left font-semibold" key={label}>{label}</th>)}<th className="px-4 py-3 text-left">Thao tác</th></tr></thead><tbody>{current.map((row) => <tr className="border-t hover:bg-slate-50" key={row.id}>{fields.map(([key]) => <td className="px-4 py-3" key={key}>{key === "status" ? <span className={`rounded-full px-2 py-1 text-xs ${row[key] ? "bg-emerald-100 text-emerald-700" : "bg-slate-100 text-slate-500"}`}>{display(row, key)}</span> : display(row, key)}</td>)}<td className="whitespace-nowrap px-4 py-3"><button className="mr-3 text-blue-600 hover:underline" onClick={() => { setEditing(row); setShowForm(true); }}>Sửa</button><button className="text-red-600 hover:underline" onClick={() => remove(row.id)}>Xóa</button></td></tr>)}</tbody></table>{current.length === 0 && <div className="p-10 text-center text-slate-500">Không có dữ liệu</div>}</div><div className="mt-5 flex justify-center gap-2">{Array.from({ length: pageCount }, (_, i) => i + 1).map((p) => <button key={p} onClick={() => setPage(p)} className={`rounded-lg border px-3 py-1.5 text-sm ${p === page ? "border-blue-600 bg-blue-600 text-white" : "bg-white hover:bg-slate-50"}`}>{p}</button>)}</div></section></main>{showForm && <CrudForm title={editing ? `Sửa ${names[kind]}` : `Thêm ${names[kind]}`} kind={kind} fields={fields} initial={editing} onClose={() => { setEditing(null); setShowForm(false); }} onSave={save} />}</div>;
}

function CrudForm({ title, fields, initial, onClose, onSave }) {
  const [form, setForm] = useState(initial || {});
  if (fields.some(([key]) => key === "sku")) return <div className="fixed inset-0 z-20 flex items-center justify-center bg-slate-950/50 p-4"><form className="w-full max-w-xl space-y-4 rounded-2xl bg-white p-6 shadow-2xl" onSubmit={(e) => { e.preventDefault(); onSave(form); }}><div className="flex justify-between"><h2 className="text-xl font-bold">{title}</h2><button type="button" onClick={onClose}>✕</button></div><ProductForm value={form} onChange={setForm} /><div className="flex justify-end gap-3"><button type="button" className="btn-outline" onClick={onClose}>Hủy</button><button className="btn">Lưu sản phẩm</button></div></form></div>;
  return <div className="fixed inset-0 z-20 flex items-center justify-center bg-slate-950/50 p-4"><form className="w-full max-w-xl space-y-4 rounded-2xl bg-white p-6 shadow-2xl" onSubmit={(e) => { e.preventDefault(); onSave(form); }}><div className="flex justify-between"><h2 className="text-xl font-bold">{title}</h2><button type="button" onClick={onClose}>✕</button></div>{fields.filter(([key]) => !["status", "created_at", "published_at"].includes(key)).map(([key, label]) => <label className="block" key={key}><span className="mb-1 block text-sm font-medium">{label}</span><input className="input" value={form[key] ?? ""} onChange={(e) => setForm({ ...form, [key]: e.target.value })} /></label>)}<div className="flex justify-end gap-3"><button type="button" className="btn-outline" onClick={onClose}>Hủy</button><button className="btn">Lưu dữ liệu</button></div></form></div>;
}
