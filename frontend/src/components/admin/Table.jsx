// Khung bảng dùng chung cho các trang quản lý
export default function Table({ headers, children, caption }) {
  return (
    <div className="admin-card min-w-0 overflow-hidden">
      <div className="w-full overflow-x-auto">
        <table className="w-full border-collapse text-sm">
          {caption && <caption className="sr-only">{caption}</caption>}
          <thead className="border-b border-slate-200 bg-slate-50/90 text-left text-xs font-semibold tracking-wide text-slate-600 uppercase">
            <tr>
              {headers.map((h) => {
                const label = typeof h === "string" ? h : h.label;
                const className = typeof h === "string" ? "" : h.className ?? "";
                return (
                  <th key={label} scope="col" className={`whitespace-nowrap px-3.5 py-3 ${className}`}>
                    {label}
                  </th>
                );
              })}
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100 [&_td]:px-3.5 [&_td]:py-3 [&_tr]:transition-colors [&_tr:hover]:bg-slate-50/70">
            {children}
          </tbody>
        </table>
      </div>
    </div>
  );
}
