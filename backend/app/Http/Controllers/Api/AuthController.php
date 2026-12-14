<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\PasswordOtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;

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
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        //kiem tra trang thai
        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        return response()->json([
            'message' => 'Thông tin tài khoản',
            'user' => new UserResource($user),
        ]);
    }


    // dang xuat tai khoan
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Đăng xuất thành công']);
    }

    
    // sua thong tin tai khoan
    public function updateProfile(UserRequest $request): JsonResponse
    {
    
        $user = $request->user();

        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $data = Arr::only(
            Arr::except($request->validated(), ['password', 'role', 'status']),
            Schema::getColumnListing('users')
        );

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

    // Gửi mã OTP về Gmail của tài khoản đang đăng nhập
    public function sendPasswordOtp(Request $request, PasswordOtpService $otpService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $result = $otpService->sendOtp($user);

        return response()->json($result['body'], $result['status']);
    }

    // Xác thực mã OTP từ Gmail để cho phép đổi mật khẩu
    public function verifyPasswordOtp(Request $request, PasswordOtpService $otpService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Mã OTP là bắt buộc.',
            'otp.digits' => 'Mã OTP phải gồm đúng 6 chữ số.',
        ]);

        $result = $otpService->verifyOtp($user, (string) $validated['otp']); 

        return response()->json($result['body'], $result['status']);
    }

    // Đổi mật khẩu sau khi đã nhập đúng OTP
    public function changePassword(Request $request, PasswordOtpService $otpService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        if (! $otpService->hasVerifiedOtp($user)) {
            return response()->json([
                'message' => 'Bạn chưa xác thực mã OTP hoặc phiên xác thực OTP đã hết hạn. Vui lòng gửi và xác thực lại mã OTP.',
            ], 403);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required' => 'Mật khẩu mới là bắt buộc.',
            'password.string' => 'Mật khẩu mới không hợp lệ.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
        ]);

        if (Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Mật khẩu mới không được trùng với mật khẩu hiện tại.',
                'errors' => [
                    'password' => ['Mật khẩu mới không được trùng với mật khẩu hiện tại.'],
                ],
            ], 422);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        $otpService->clearOtpState($user);

        // Thu hồi các token đăng nhập ở thiết bị khác, giữ nguyên phiên hiện tại.
        $currentToken = $user->currentAccessToken();
        if ($currentToken instanceof PersonalAccessToken) {
            $user->tokens()->whereKeyNot($currentToken->getKey())->delete();
        }

        return response()->json([
            'message' => 'Đổi mật khẩu thành công.',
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
