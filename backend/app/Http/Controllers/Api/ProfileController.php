<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;

class ProfileController extends Controller
{
    // GET /api/profile | /api/auth/profile | /api/auth/me - Lấy thông tin tài khoản đang đăng nhập.
    public function show(Request $request): UserResource|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        return new UserResource($user);
    }

    // PUT|PATCH /api/profile | /api/auth/profile - Cập nhật thông tin tài khoản hiện tại.
    public function update(UpdateProfileRequest $request): UserResource|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $data = Arr::only($request->validated(), Schema::getColumnListing('users'));

        // Nếu đổi email thì đặt lại trạng thái xác thực email (email_verified_at).
        if (array_key_exists('email', $data)
            && $data['email'] !== $user->email
            && Schema::hasColumn('users', 'email_verified_at')) {
            $user->email_verified_at = null;
        }

        $user->fill($data);
        $user->save();

        return (new UserResource($user->refresh()))
            ->additional(['message' => 'Cập nhật thông tin tài khoản thành công.']);
    }

    // PUT|PATCH|POST /api/profile/password | /api/auth/profile/password | /api/auth/change-password
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $user->forceFill([
            'password' => Hash::make($request->validated('password')),
        ])->save();

        // Thu hồi các token đăng nhập ở thiết bị khác, giữ nguyên phiên hiện tại.
        $currentToken = $user->currentAccessToken();
        if ($currentToken instanceof PersonalAccessToken) {
            $user->tokens()->whereKeyNot($currentToken->getKey())->delete();
        }

        return response()->json([
            'message' => 'Đổi mật khẩu thành công.',
        ]);
    }

    // Từ chối truy cập nếu tài khoản bị khóa sau khi đã cấp token.
    private function ensureAccountIsActive(User $user): ?JsonResponse
    {
        if ($user->status !== null && (int) $user->status !== 1) {
            return response()->json([
                'message' => 'Tài khoản đã bị khóa.',
            ], 403);
        }

        return null;
    }
}
