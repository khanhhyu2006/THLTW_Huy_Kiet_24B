// Ảnh nhỏ trong bảng quản trị: có thumbnail_url thì hiện ảnh, không thì ô xám
export default function ProductThumbCell({ product }) {
  const src =
    product.thumbnail_url ||
    (product.thumbnail &&
    (product.thumbnail.startsWith("http") || product.thumbnail.startsWith("/"))
      ? product.thumbnail
      : null);

  if (!src) {
    return <div className="h-12 w-12 rounded bg-gray-100" />;
  }

  return (
    // eslint-disable-next-line @next/next/no-img-element
    <img
      src={src}
      alt={product.name}
      className="h-12 w-12 rounded object-cover"
    />
  );
}
