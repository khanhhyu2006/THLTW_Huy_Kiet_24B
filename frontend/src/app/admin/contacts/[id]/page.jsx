import { notFound } from "next/navigation";
import ContactDetailClient from "@/components/admin/contacts/ContactDetailClient";
import { contacts, getUserById } from "@/data/mock";

export async function generateMetadata({ params }) {
  const { id } = await params;
  const contact = contacts.find((c) => c.id === Number(id));
  return {
    title: contact ? `Liên hệ: ${contact.subject}` : "Chi tiết liên hệ",
  };
}

export default async function AdminContactDetailPage({ params }) {
  const { id } = await params;
  const contact = contacts.find((c) => c.id === Number(id));

  if (!contact) {
    notFound();
  }

  const replier = contact.replied_by ? getUserById(contact.replied_by) : null;

  return (
    <ContactDetailClient
      initialContact={contact}
      replierName={replier?.name ?? null}
    />
  );
}
