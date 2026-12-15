<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_USER = 'user';
    public const ROLE_ADMIN = 'admin';

    // khai báo các trường dữ liệu có thể gán giá trị hàng loạt (mass assignable)
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'role',
        'status',
    ];

    // khai báo các trường dữ liệu ẩn khi chuyển đổi đối tượng User thành mảng hoặc JSON
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // khai báo kiểu dữ liệu cho các trường trong cơ sở dữ liệu
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => 'integer',
        ];
    }

    // Lấy giỏ hàng hiện tại của người dùng.
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    // Danh sách đơn hàng thuộc về người dùng này.
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
