<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    // ham dang ky
    public function register(UserRequest $request): JsonResponse
    {
        $validatedData = $request->validated();

        $attributes = [
            'name'     => $validatedData['name'],
            'email'    => $validatedData['email'],
            'password' => Hash::make($validatedData['password']),
            'phone'    => $validatedData['phone'] ?? null,
            'address'  => $validatedData['address'] ?? null,
            'role'     => $validatedData['role'] ?? 'customer',
            'status'   => $validatedData['status'] ?? 1,
        ];

        // Tạo người dùng mới (tương thích cả bảng users mặc định và bảng đã thêm cột mở rộng)
        $user = User::create(Arr::only($attributes, Schema::getColumnListing('users')));

        return response()->json([
            'message' => 'Đăng ký tài khoản thành công',
            'user'    => $user,
        ], 201);
    }

    // POST /api/auth/login - Đăng nhập lấy Sanctum Bearer token
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email là bắt buộc.',
            'email.email' => 'Email không đúng định dạng.',
            'password.required' => 'Mật khẩu là bắt buộc.',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Email hoặc mật khẩu không đúng.',
            ], 401);
        }

        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ]);
    }
    //xem tai khoan
    public function me(Request $request): JsonReponse
    {
        $user = $request->user();

        //kiem tra trang thai
        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        return (new UserReponse($user))
            ->additional(['message' => 'Thông tin tài khoản']);
    }
    // dang xuat tai khoan
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Đăng xuất thành công']);
    }
    // sua thong tin tai khoan
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:15'],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Tên là bắt buộc.',
            'name.max' => 'Tên không được vượt quá 255 ký tự.',
            'email.required' => 'Email là bắt buộc.',
            'email.email' => 'Email không đúng định dạng.',
            'email.unique' => 'Email đã tồn tại.',
            'phone.max' => 'Số điện thoại không được vượt quá 15 ký tự.',
            'address.max' => 'Địa chỉ không được vượt quá 255 ký tự.',
        ]);

        $data = Arr::only($validated, Schema::getColumnListing('users'));

        // Nếu đổi email thì đặt lại trạng thái xác thực email (email_verified_at).
        if (array_key_exists('email', $data)
            && $data['email'] !== $user->email
            && Schema::hasColumn('users', 'email_verified_at')) {
            $user->email_verified_at = null;
        }

        $user->fill($data);
        $user->save();

        return response()->json([
            'message' => 'Cập nhật thông tin tài khoản thành công.',
            'user' => new UserResource($user->refresh()),
        ]);
    }

    // xem thong tin tai khoan
    public function me(Request $request): JsonResponse
    {
        // Lấy thông tin người dùng hiện tại từ yêu cầu
        $user = $request->user();

        // Kiểm tra trạng thái tài khoản trước khi trả về thông tin
        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        return response()->json([
            'message' => 'Thông tin tài khoản.',
            'user' => new UserResource($user),
        ]);
    }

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
