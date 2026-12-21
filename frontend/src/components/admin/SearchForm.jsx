import { SearchIcon } from "@/components/admin/Icons";

// Ô tìm kiếm dạng GET dùng chung cho các trang quản lý; children: bộ lọc thêm (nếu có)
export default function SearchForm({
  action,
  defaultValue = "",
  placeholder = "Tìm kiếm...",
  children,
}) {
  return (
    <form
      method="GET"
      action={action}
      className="admin-card mb-4 flex flex-wrap items-center gap-2.5 p-3.5"
    >
      <div className="relative min-w-52 flex-1">
        <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
          <SearchIcon className="h-4 w-4" />
        </span>
        <input
          name="q"
          type="search"
          defaultValue={defaultValue}
          placeholder={placeholder}
          className="input pl-9"
        />
      </div>
      {children}
      <button type="submit" className="btn-outline">
        Lọc
      </button>
    </form>
  );
}
