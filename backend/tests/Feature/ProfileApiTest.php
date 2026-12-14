<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_endpoints_require_authentication(): void
    {
        $this->getJson('/api/profile')->assertUnauthorized();
        $this->getJson('/api/auth/profile')->assertUnauthorized();
        $this->getJson('/api/auth/me')->assertUnauthorized();

        $this->putJson('/api/profile', ['name' => 'Guest'])->assertUnauthorized();
        $this->patchJson('/api/auth/profile', ['name' => 'Guest'])->assertUnauthorized();

        $this->putJson('/api/profile/password', [
            'current_password' => '123456',
            'password' => '654321',
            'password_confirmation' => '654321',
        ])->assertUnauthorized();

        $this->putJson('/api/auth/change-password', [
            'current_password' => '123456',
            'password' => '654321',
            'password_confirmation' => '654321',
        ])->assertUnauthorized();
    }

    public function test_authenticated_user_can_view_profile_via_all_profile_routes(): void
    {
        $user = User::factory()->create([
            'name' => 'Đặng Thành Kiệt',
            'email' => 'kiet@example.com',
            'password' => '123456',
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        foreach (['/api/profile', '/api/auth/profile', '/api/auth/me'] as $uri) {
            $this->withHeader('Authorization', 'Bearer '.$token)
                ->getJson($uri)
                ->assertOk()
                ->assertJsonPath('data.id', $user->id)
                ->assertJsonPath('data.name', 'Đặng Thành Kiệt')
                ->assertJsonPath('data.email', 'kiet@example.com')
                ->assertJsonMissingPath('data.password')
                ->assertJsonMissingPath('data.remember_token');
        }
    }

    public function test_user_can_update_profile_with_put_and_patch_and_validates_input(): void
    {
        $user = User::factory()->create([
            'name' => 'Đặng Thành Kiệt',
            'email' => 'kiet@example.com',
            'password' => '123456',
            'email_verified_at' => now(),
        ]);

        $otherUser = User::factory()->create([
            'email' => 'other@example.com',
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        // PUT giữ nguyên email của chính mình -> hợp lệ.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/profile', [
                'name' => 'Đặng Thành Kiệt (Updated)',
                'email' => 'kiet@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Cập nhật thông tin tài khoản thành công.')
            ->assertJsonPath('data.name', 'Đặng Thành Kiệt (Updated)')
            ->assertJsonPath('data.email', 'kiet@example.com');

        $this->assertNotNull($user->fresh()->email_verified_at);

        // PATCH chỉ đổi email (không cần gửi lại name) -> đặt lại email_verified_at = null.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->patchJson('/api/auth/profile', [
                'email' => 'kiet.new@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Đặng Thành Kiệt (Updated)')
            ->assertJsonPath('data.email', 'kiet.new@example.com');

        $this->assertNull($user->fresh()->email_verified_at);

        // Email trùng với người dùng khác -> 422.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/profile', [
                'name' => 'Đặng Thành Kiệt',
                'email' => $otherUser->email,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        // Thiếu name khi gọi PUT và phone sai định dạng -> 422.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/profile', [
                'phone' => 'abc-invalid',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone']);
    }

    public function test_profile_update_supports_extended_columns_and_prevents_privilege_escalation(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 15)->nullable();
            }
            if (! Schema::hasColumn('users', 'address')) {
                $table->string('address', 255)->nullable();
            }
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 30)->default('customer');
            }
            if (! Schema::hasColumn('users', 'status')) {
                $table->tinyInteger('status')->default(1);
            }
        });

        $user = User::factory()->create([
            'name' => 'Khách hàng A',
            'email' => 'customer@example.com',
            'password' => '123456',
        ]);

        DB::table('users')->where('id', $user->id)->update([
            'role' => 'customer',
            'status' => 1,
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        // Thử gửi thêm role=admin, status=0, password mới -> phải bị bỏ qua hoàn toàn.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/profile', [
                'name' => 'Khách hàng A Updated',
                'phone' => '0901234567',
                'address' => '123 Nguyễn Huệ, TP.HCM',
                'role' => 'admin',
                'status' => 0,
                'password' => 'hacked123',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Khách hàng A Updated')
            ->assertJsonPath('data.phone', '0901234567')
            ->assertJsonPath('data.address', '123 Nguyễn Huệ, TP.HCM')
            ->assertJsonPath('data.role', 'customer')
            ->assertJsonPath('data.status', 1);

        $fresh = $user->fresh();
        $this->assertSame('customer', $fresh->role);
        $this->assertSame(1, $fresh->status);
        $this->assertTrue(Hash::check('123456', $fresh->password));
    }

    public function test_locked_account_receives_403_on_profile_endpoints(): void
    {
        if (! Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->tinyInteger('status')->default(1);
            });
        }

        $user = User::factory()->create([
            'name' => 'Locked User',
            'email' => 'locked-profile@example.com',
            'password' => '123456',
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;
        DB::table('users')->where('id', $user->id)->update(['status' => 0]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/profile')
            ->assertForbidden()
            ->assertJsonPath('message', 'Tài khoản đã bị khóa.');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/profile', ['name' => 'New Name'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Tài khoản đã bị khóa.');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/profile/password', [
                'current_password' => '123456',
                'password' => '654321',
                'password_confirmation' => '654321',
            ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Tài khoản đã bị khóa.');
    }

    public function test_user_can_change_password_and_other_tokens_are_revoked(): void
    {
        $user = User::factory()->create([
            'name' => 'Đặng Thành Kiệt',
            'email' => 'password-user@example.com',
            'password' => '123456',
        ]);

        $currentToken = $user->createToken('device-current');
        $otherToken = $user->createToken('device-other');

        // Sai mật khẩu hiện tại -> 422.
        $this->withHeader('Authorization', 'Bearer '.$currentToken->plainTextToken)
            ->putJson('/api/profile/password', [
                'current_password' => 'wrong-pass',
                'password' => '654321',
                'password_confirmation' => '654321',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);

        // Mật khẩu mới trùng mật khẩu cũ -> 422.
        $this->withHeader('Authorization', 'Bearer '.$currentToken->plainTextToken)
            ->putJson('/api/profile/password', [
                'current_password' => '123456',
                'password' => '123456',
                'password_confirmation' => '123456',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        // Mật khẩu mới quá ngắn và không khớp xác nhận -> 422.
        $this->withHeader('Authorization', 'Bearer '.$currentToken->plainTextToken)
            ->putJson('/api/auth/change-password', [
                'current_password' => '123456',
                'password' => '123',
                'password_confirmation' => '456',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        // Đổi mật khẩu thành công.
        $this->withHeader('Authorization', 'Bearer '.$currentToken->plainTextToken)
            ->putJson('/api/profile/password', [
                'current_password' => '123456',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Đổi mật khẩu thành công.');

        // Token phiên hiện tại vẫn tồn tại, token thiết bị khác bị thu hồi.
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $currentToken->accessToken->id,
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $otherToken->accessToken->id,
        ]);

        // Đăng nhập bằng mật khẩu cũ thất bại, mật khẩu mới thành công.
        $this->postJson('/api/auth/login', [
            'email' => 'password-user@example.com',
            'password' => '123456',
        ])->assertUnauthorized();

        $this->postJson('/api/auth/login', [
            'email' => 'password-user@example.com',
            'password' => 'newpass123',
        ])->assertOk()
            ->assertJsonPath('user.email', 'password-user@example.com');
    }
}
