"use client";

import { useState } from "react";
import StatusBadge from "@/components/admin/StatusBadge";

/**
 * Bộ chuyển đổi nhanh trạng thái khóa / mở khóa tài khoản ngay trên trang chi tiết thành viên.
 */
export default function UserStatusAction({ initialStatus, userName }) {
  const [status, setStatus] = useState(initialStatus);
  const [notice, setNotice] = useState("");

  function handleToggle() {
    const next = status === 1 ? 0 : 1;
    setStatus(next);
    setNotice(
      next === 1
        ? `Đã mở khóa tài khoản "${userName}" (mô phỏng).`
        : `Đã tạm khóa tài khoản "${userName}" (mô phỏng).`
    );
  }

  return (
    <div className="flex flex-col items-start gap-2 sm:items-end">
      <div className="flex flex-wrap items-center gap-2">
        <StatusBadge status={status} type="account" />
        <button
          type="button"
          onClick={handleToggle}
          className={
            status === 1
              ? "btn-outline border-red-200 px-3 py-1.5 text-xs text-red-700 hover:bg-red-50 hover:text-red-800"
              : "btn px-3 py-1.5 text-xs"
          }
        >
          {status === 1 ? "Khóa tài khoản" : "Mở khóa tài khoản"}
        </button>
      </div>
      {notice && (
        <p role="status" className="text-xs font-medium text-emerald-700">
          {notice}
        </p>
      )}
    </div>
  );
}
