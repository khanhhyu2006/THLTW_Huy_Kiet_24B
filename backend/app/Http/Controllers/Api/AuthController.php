<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    //ham dang ky
    public function register(Request $request)
    {
        // khai bao dua lieu dau vao
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',

        ]);

        // tao nguoi dung moi
        $user = \App\Models\User::create([
            'name' => $validatedData['name'],
            'email' => $validatedData['email'],
            'password' => bcrypt($validatedData['password']),
            'address' => $validatedData['address'] ?? null,
            'phone' => $validatedData['phone'] ?? null,
        ]);

        // tra ve ket qua dang ky thanh cong
        return response()->json(['message' => 'User registered successfully', 'user' => $user], 201);
    }
}
