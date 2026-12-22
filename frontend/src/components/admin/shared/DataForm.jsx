"use client";

export default function DataForm({ fields, value = {}, onChange }) {
  const set = (key, next) => onChange({ ...value, [key]: next });
  return <div className="grid gap-5 sm:grid-cols-2">{fields.map(([key, label]) => <label className={/[description|content|excerpt]/.test(key) ? "sm:col-span-2" : ""} key={key}><span className="mb-1 block text-sm font-medium text-slate-700">{label}</span>{/[description|content|excerpt]/.test(key) ? <textarea className="input min-h-28" value={value[key] ?? ""} onChange={(e) => set(key, e.target.value)} /> : <input className="input" value={value[key] ?? ""} onChange={(e) => set(key, e.target.value)} />}</label>)}</div>;
}
