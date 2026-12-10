<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthLoginApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_succeeds_and_returns_valid_sanctum_bearer_token(): void
    {
        $user = User::factory()->create([
            'name' => 'Nguyễn Văn A',
            'email' => 'member@example.com',
            'password' => '123456',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'member@example.com',
            'password' => '123456',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Đăng nhập thành công.')
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', 'member@example.com')
            ->assertJsonMissingPath('user.password');

        $token = $response->json('token');
        $this->assertNotEmpty($token);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id,
            'name' => 'auth-token',
        ]);

        // Kiểm tra token vừa cấp dùng được cho route bảo vệ bởi auth:sanctum.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('email', 'member@example.com');
    }

    public function test_login_fails_with_wrong_password_or_unknown_email(): void
    {
        User::factory()->create([
            'email' => 'member@example.com',
            'password' => '123456',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'member@example.com',
            'password' => 'sai-mat-khau',
        ])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Email hoặc mật khẩu không đúng.');

        $this->postJson('/api/auth/login', [
            'email' => 'khongtontai@example.com',
            'password' => '123456',
        ])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Email hoặc mật khẩu không đúng.');
    }

    public function test_login_validates_required_and_email_format(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);

        $this->postJson('/api/auth/login', [
            'email' => 'not-an-email',
            'password' => '123456',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_rejects_locked_account_with_403(): void
    {
        if (! Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->tinyInteger('status')->default(1);
            });
        }

        $user = User::factory()->create([
            'email' => 'locked@example.com',
            'password' => '123456',
        ]);

        DB::table('users')->where('id', $user->id)->update(['status' => 0]);

        $this->postJson('/api/auth/login', [
            'email' => 'locked@example.com',
            'password' => '123456',
        ])
            ->assertStatus(403)
            ->assertJsonPath('message', 'Tài khoản đã bị khóa.');
    }

    public function test_login_is_rate_limited_after_five_attempts_per_minute(): void
    {
        User::factory()->create([
            'email' => 'member@example.com',
            'password' => '123456',
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'member@example.com',
                'password' => 'wrong-password',
            ])->assertStatus(401);
        }

        $this->postJson('/api/auth/login', [
            'email' => 'member@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_register_login_and_logout_revokes_sanctum_token(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Nguyễn Khánh Huy',
            'email' => 'huy@example.com',
            'password' => '123456',
            'password_confirmation' => '123456',
        ])
            ->assertCreated()
            ->assertJsonPath('message', 'Đăng ký tài khoản thành công')
            ->assertJsonPath('user.email', 'huy@example.com');

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'huy@example.com',
            'password' => '123456',
        ])->assertOk();

        $token = $loginResponse->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Đăng xuất thành công');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
