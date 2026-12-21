// Nhãn + ô nhập liệu + gợi ý / báo lỗi, dùng chung cho mọi form
export default function Field({
  label,
  htmlFor,
  required = false,
  hint,
  error,
  children,
}) {
  return (
    <div className="space-y-1.5">
      {htmlFor ? (
        <label htmlFor={htmlFor} className="block text-sm font-medium text-slate-700">
          {label}
          {required && (
            <span className="ml-0.5 text-red-600" aria-hidden="true">
              *
            </span>
          )}
        </label>
      ) : (
        <label className="block">
          <span className="mb-1.5 block text-sm font-medium text-slate-700">
            {label}
            {required && (
              <span className="ml-0.5 text-red-600" aria-hidden="true">
                *
              </span>
            )}
          </span>
          {children}
        </label>
      )}

      {htmlFor && children}

      {error ? (
        <p role="alert" className="text-xs font-medium text-red-600">
          {error}
        </p>
      ) : hint ? (
        <p className="text-xs text-slate-500">{hint}</p>
      ) : null}
    </div>
  );
}
