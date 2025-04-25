<?php

namespace Tests\Feature\Controllers;

use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\Database\Seeds\UserSeeder;

class AuthControllerTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $seed = UserSeeder::class;
    protected $basePath = ROOTPATH . 'tests/_support/Database/Seeds/';

    protected function setUp(): void
    {
        parent::setUp();
    }

    // 測試前台登入成功
    public function testLoginSuccess()
    {
        $result = $this->post('/api/auth/login', [
            'email'    => 'test@example.com',
            'password' => 'password123',
        ]);

        $result->assertOK();
        $result->assertJSONFragment(['status' => true]);

        $body = json_decode($result->getJSON(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('token', $body['data']);
        $this->assertArrayHasKey('user', $body['data']);
    }

    // 測試前台登入缺少帳號和密碼
    public function testLoginFailureMissingCredentials()
    {
        $result = $this->post('/api/auth/login', []);

        $result->assertOK();
        $result->assertJSONFragment(['status' => false]);
        $result->assertJSONFragment(['message' => '請輸入帳號和密碼']);
    }

    // 測試前台登入使用錯誤密碼
    public function testLoginFailureInvalidCredentials()
    {
        $result = $this->post('/api/auth/login', [
            'email'    => 'test@example.com',
            'password' => 'wrongpassword',
        ]);

        $result->assertOK();
        $result->assertJSONFragment(['status' => false]);
        $result->assertJSONFragment(['message' => '登入時發生錯誤 : 帳號或密碼錯誤']);
    }

    // 測試前台登入停用帳號
    public function testLoginFailureDisabledAccount()
    {
        $result = $this->post('/api/auth/login', [
            'email'    => 'disabled@example.com',
            'password' => 'password123',
        ]);

        $result->assertOK();
        $result->assertJSONFragment(['status' => false]);
        $result->assertJSONFragment(['message' => '帳號已停用']);
    }

    // 測試後台登入成功
    public function testLoginBackendSuccess()
    {
        $result = $this->post('/api/auth/login-backend', [
            'email'    => 'admin@example.com',
            'password' => 'password123',
        ]);

        $result->assertOK();
        $result->assertJSONFragment(['status' => true]);
    }

    // 測試後台登入權限不足
    public function testLoginBackendFailureInvalidRole()
    {
        $result = $this->post('/api/auth/login-backend', [
            'email'    => 'test@example.com',
            'password' => 'password123',
        ]);

        $result->assertOK();
        $result->assertJSONFragment(['status' => false]);
        $result->assertJSONFragment(['message' => '無權限訪問']);
    }

    // 測試後台登入使用錯誤密碼
    public function testLoginBackendFailureInvalidCredentials()
    {
        $result = $this->post('/api/auth/login-backend', [
            'email'    => 'admin@example.com',
            'password' => 'wrongpassword',
        ]);

        $result->assertOK();
        $result->assertJSONFragment(['status' => false]);
        $result->assertJSONFragment(['message' => '登入時發生錯誤 : 帳號或密碼錯誤']);
    }

    // E股投登入成功
    public function testLoginAutoVoteSuccess()
    {
        $result = $this->post('/api/auth/login-autoVote', [
            'email'    => 'autovote@example.com',
            'password' => 'password123',
        ]);

        $result->assertOK();
        $result->assertJSONFragment(['status' => true]);

        $body = json_decode($result->getJSON(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('token', $body['data']);
        $this->assertArrayHasKey('user', $body['data']);
    }

    // E股投登入缺少帳號和密碼
    public function testLoginAutoVoteFailureMissingCredentials()
    {
        $result = $this->post('/api/auth/login-autoVote', []);

        $result->assertOK();
        $result->assertJSONFragment(['status' => false]);
        $result->assertJSONFragment(['message' => '請輸入帳號和密碼']);
    }

    // E股投登入權限不足
    public function testLoginAutoVoteFailureInvalidPermission()
    {
        $result = $this->post('/api/auth/login-autoVote', [
            'email'    => 'test@example.com',
            'password' => 'password123',
        ]);

        $result->assertOK();
        $result->assertJSONFragment(['status' => false]);
        $result->assertJSONFragment(['message' => '無權限訪問']);
    }

    // 請求重置密碼成功
    public function testRequestPasswordResetSuccess()
    {
        $result = $this->post('/api/auth/request-reset', [
            'email' => 'test@example.com',
        ]);

        $result->assertOK();
        $result->assertJSONFragment(['status' => true]);
    }

    // 請求重置密碼缺少 email 的情境
    public function testRequestPasswordResetFailureMissingEmail()
    {
        $result = $this->post('/api/auth/request-reset', []);

        $result->assertOK();
        $result->assertJSONFragment(['status' => false]);
        $result->assertJSONFragment(['message' => '請提供電子郵件']);
    }

    // 請求重置密碼 email 不存在
    public function testRequestPasswordResetFailureInvalidEmail()
    {
        $result = $this->post('/api/auth/request-reset', [
            'email' => 'nonexistent@example.com',
        ]);

        $result->assertOK();
        $result->assertJSONFragment(['status' => false]);
        $result->assertJSONFragment(['message' => '請求重置密碼時發生錯誤 : 找不到此電子郵件帳號']);
    }

    // 重設密碼成功
    public function testResetPasswordSuccess()
    {
        // 手動為使用者設定 reset token
        $userModel = new UserModel();
        $user = $userModel->getByAccount('test@example.com');
        $token = 'resettoken123';
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $userModel->update($user->id, [
            'u_VerifyToken' => $token,
            'u_VerifyExpires' => $expiry,
        ]);

        $result = $this->post("/api/auth/reset-password/{$token}", [
            'password' => 'newpassword123',
        ]);

        $result->assertOK();
        $result->assertJSONFragment(['status' => true]);

        // 確認可以用新密碼登入
        $login = $this->post('/api/auth/login', [
            'email'    => 'test@example.com',
            'password' => 'newpassword123',
        ]);
        $login->assertOK();
        $login->assertJSONFragment(['status' => true]);
    }

    // 重設密碼缺少密碼
    public function testResetPasswordFailureMissingPassword()
    {
        $userModel = new UserModel();
        $user = $userModel->getByAccount('test@example.com');
        $token = 'token1234';
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $userModel->update($user->id, [
            'u_VerifyToken' => $token,
            'u_VerifyExpires' => $expiry,
        ]);

        $result = $this->post("/api/auth/reset-password/{$token}", []);

        $result->assertOK();
        $result->assertJSONFragment(['status' => false]);
        $result->assertJSONFragment(['message' => '請提供密碼']);
    }

    // 重設密碼無效的 token
    public function testResetPasswordFailureInvalidToken()
    {
        $result = $this->post('/api/auth/reset-password/invalidtoken', [
            'password' => 'whatever',
        ]);

        $result->assertOK();
        $result->assertJSONFragment(['status' => false]);
        $result->assertJSONFragment(['message' => '重置密碼時發生錯誤 : 無效或已過期的重置連結,請重新申請']);
    }
}
