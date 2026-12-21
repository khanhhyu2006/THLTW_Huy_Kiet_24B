export default function PagePlaceholder({ title }) {
  return (
    <main className="mx-auto min-h-screen max-w-7xl px-6 py-10">
      <h1 className="text-2xl font-bold text-gray-900">{title}</h1>
      <p className="mt-2 text-gray-500">Trang giao diện dùng dữ liệu mẫu trong src/data/mock.js.</p>
    </main>
  );
}
