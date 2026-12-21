import AdminShell from "@/components/admin/AdminShell";

export const metadata = {
  title: {
    default: "Quản trị hệ thống",
    template: "%s | Admin — Aura Accessories",
  },
};

export default function AdminLayout({ children }) {
  return <AdminShell>{children}</AdminShell>;
}
