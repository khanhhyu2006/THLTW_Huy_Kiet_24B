<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    //ham dang ky
    public function register(UserRequest $request)
    {
        $validatedData = $request->validated();

    // Tạo người dùng mới
    $user = User::create([
        'name'     => $validatedData['name'],
        'email'    => $validatedData['email'],
        'password' => Hash::make($validatedData['password']),
        'phone'    => $validatedData['phone'] ?? null,
        'address'  => $validatedData['address'] ?? null,
        'role'     => $validatedData['role'] ?? 'customer',
        'status'   => $validatedData['status'] ?? 1,
    ]);

    return response()->json([
        'message' => 'Đăng ký tài khoản thành công',
        'user'    => $user,
    ], 201);
    }
    // dang xuat tai khoan
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Đăng xuất thành công']);
    }
    
}
