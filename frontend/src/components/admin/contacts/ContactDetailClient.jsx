"use client";

import Link from "next/link";
import { useState } from "react";
import {
  AlertCircleIcon,
  CheckCircleIcon,
  MailIcon,
  PhoneIcon,
  SendIcon,
} from "@/components/admin/Icons";
import PageHeader from "@/components/admin/PageHeader";
import StatusBadge from "@/components/admin/StatusBadge";
import Field from "@/components/ui/Field";
import { users } from "@/data/mock";
import { formatDate } from "@/lib/format";

const defaultAdmin = users.find((u) => u.role === "admin") ?? users[0];

const REPLY_TEMPLATES = [
  {
    label: "Tư vấn chọn size",
    text: "Chào bạn, với chiều dài chân tương ứng size 38.5, mẫu giày Nike AF1 phom chuẩn bạn nên chọn size 39 để mang thoải mái cả ngày nhé. Nếu cần hỗ trợ đổi size trong 7 ngày, Aura Accessories luôn sẵn sàng hỗ trợ miễn phí ạ.",
  },
  {
    label: "Hỗ trợ bảo hành / đổi trả",
    text: "Chào bạn, Aura Accessories rất tiếc về sự bất tiện bạn gặp phải. Bạn vui lòng gửi kèm mã đơn hàng hoặc số điện thoại đặt mua để bộ phận CSKH kiểm tra thời hạn bảo hành và hướng dẫn đổi mới/sửa chữa miễn phí cho mình nhé.",
  },
  {
    label: "Hỗ trợ gói quà",
    text: "Chào bạn, shop có hỗ trợ miễn phí hộp quà chính hãng kèm thiệp viết tay theo yêu cầu. Bạn chỉ cần ghi chú nội dung thiệp ở bước thanh toán là được ạ.",
  },
];

export default function ContactDetailClient({ initialContact, replierName }) {
  const [contact, setContact] = useState(initialContact);
  const [replyText, setReplyText] = useState(initialContact.reply_content ?? "");
  const [error, setError] = useState("");
  const [sentNotice, setSentNotice] = useState("");

  function handleSubmit(e) {
    e.preventDefault();
    setError("");
    setSentNotice("");

    if (!replyText.trim()) {
      setError("Vui lòng nhập nội dung phản hồi trước khi gửi cho khách hàng.");
      return;
    }

    const nowIso = new Date().toISOString();
    setContact((prev) => ({
      ...prev,
      reply_content: replyText.trim(),
      status: "replied",
      replied_by: 1,
      replied_at: nowIso,
      updated_at: nowIso,
    }));
    setSentNotice("Đã ghi nhận nội dung phản hồi và chuyển trạng thái sang Đã phản hồi (mô phỏng).");
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={contact.subject}
        description={`Yêu cầu liên hệ #${contact.id} · Gửi lúc ${formatDate(contact.created_at)}`}
        breadcrumbs={[
          { label: "Admin", href: "/admin" },
          { label: "Liên hệ", href: "/admin/contacts" },
          { label: `#${contact.id}` },
        ]}
        backHref="/admin/contacts"
        backLabel="Về danh sách liên hệ"
        actions={<StatusBadge status={contact.status} type="contact" />}
      />

      <div className="grid gap-6 xl:grid-cols-12">
        {/* Cột trái (4 cột): Thông tin người gửi */}
        <aside className="min-w-0 space-y-6 xl:col-span-4">
          <section className="admin-card p-5">
            <h2 className="text-base font-semibold text-slate-900">Thông tin người gửi</h2>
            <dl className="mt-4 space-y-3 text-sm">
              <div>
                <dt className="text-xs text-slate-500">Họ và tên</dt>
                <dd className="mt-0.5 font-semibold text-slate-900">{contact.name}</dd>
              </div>
              <div className="flex items-center gap-2 text-slate-700">
                <MailIcon className="h-4 w-4 shrink-0 text-slate-400" />
                <a href={`mailto:${contact.email}`} className="break-all hover:text-brand hover:underline">
                  {contact.email}
                </a>
              </div>
              <div className="flex items-center gap-2 text-slate-700">
                <PhoneIcon className="h-4 w-4 shrink-0 text-slate-400" />
                <span className="tabular-nums">{contact.phone ?? "Không cung cấp SĐT"}</span>
              </div>
              <div className="border-t border-slate-100 pt-3">
                <dt className="text-xs text-slate-500">Thời gian tiếp nhận</dt>
                <dd className="tabular-nums mt-0.5 text-xs font-medium text-slate-800">
                  {formatDate(contact.created_at)}
                </dd>
              </div>
              {contact.replied_at && (
                <div>
                  <dt className="text-xs text-slate-500">Phản hồi gần nhất</dt>
                  <dd className="tabular-nums mt-0.5 text-xs font-medium text-emerald-700">
                    {replierName ?? defaultAdmin?.name ?? "Quản trị viên"} · {formatDate(contact.replied_at)}
                  </dd>
                </div>
              )}
            </dl>
          </section>
        </aside>

        {/* Cột phải (8 cột): Nội dung tin nhắn & Form phản hồi */}
        <div className="min-w-0 space-y-6 xl:col-span-8">
          <section className="admin-card p-5 sm:p-6">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
              <h2 className="text-base font-semibold text-slate-900">Nội dung khách hàng gửi</h2>
              <span className="tabular-nums text-xs text-slate-500">
                {formatDate(contact.created_at)}
              </span>
            </div>
            <p className="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-800">
              {contact.message}
            </p>
          </section>

          <section className="admin-card p-5 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">
              {contact.status === "replied" ? "Cập nhật nội dung phản hồi" : "Gửi phản hồi khách hàng"}
            </h2>
            <p className="mt-0.5 text-xs text-slate-500">
              Nội dung phản hồi sẽ lưu vào trường <code className="rounded bg-slate-100 px-1 py-0.5 text-[11px]">reply_content</code> và gửi tới email {contact.email}.
            </p>

            {/* Mẫu câu phản hồi nhanh */}
            <div className="mt-4">
              <p className="mb-2 text-xs font-medium text-slate-600">Chèn nhanh mẫu trả lời:</p>
              <div className="flex flex-wrap gap-1.5">
                {REPLY_TEMPLATES.map((tpl) => (
                  <button
                    key={tpl.label}
                    type="button"
                    onClick={() => {
                      setReplyText(tpl.text);
                      setError("");
                    }}
                    className="cursor-pointer rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 transition-colors hover:border-blue-300 hover:bg-blue-50 hover:text-brand"
                  >
                    {tpl.label}
                  </button>
                ))}
              </div>
            </div>

            {error && (
              <div
                role="alert"
                className="mt-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-800"
              >
                <AlertCircleIcon className="mt-0.5 h-4 w-4 shrink-0 text-red-600" />
                <span>{error}</span>
              </div>
            )}

            {sentNotice && (
              <div
                role="status"
                className="mt-4 flex items-start gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-800"
              >
                <CheckCircleIcon className="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                <span>{sentNotice}</span>
              </div>
            )}

            <form onSubmit={handleSubmit} className="mt-4 space-y-4">
              <Field label="Nội dung phản hồi (reply_content)" htmlFor="contact-reply" required>
                <textarea
                  id="contact-reply"
                  rows={5}
                  placeholder="Nhập câu trả lời chi tiết gửi tới khách hàng..."
                  value={replyText}
                  onChange={(e) => {
                    setReplyText(e.target.value);
                    if (error) setError("");
                  }}
                  className={`input ${error ? "input-error" : ""}`}
                />
              </Field>

              <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                <Link href="/admin/contacts" className="btn-outline">
                  Quay lại danh sách
                </Link>
                <button type="submit" className="btn">
                  <SendIcon className="h-4 w-4" />
                  {contact.status === "replied" ? "Lưu & Gửi lại phản hồi" : "Gửi phản hồi"}
                </button>
              </div>
            </form>
          </section>
        </div>
      </div>
    </div>
  );
}
