<?php

namespace Tests\Feature\Controllers;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\Database\Seeds\UserSeeder;

class UserControllerTest extends CIUnitTestCase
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

    // 測試註冊成功
    public function testRegisterSuccess()
    {
        $payload = [
            'name'       => 'New User',
            'email'      => 'newuser@example.com',
            'password'   => 'password123',
            'phone'      => '0911222333',
            'postalCode' => '500',
            'address'    => '測試地址',
            'locationId' => 1,
        ];

        $result = $this
            ->withBody(json_encode($payload))
            ->post('/api/auth/register');

        $result->assertOK();
        $result->assertJSONFragment(['status' => true]);
    }

    // 測試註冊缺少必要欄位
    public function testRegisterFailureMissingData()
    {
        $result = $this
            ->withBody(json_encode([]))
            ->post('/api/auth/register');

        $result->assertOK();
        $result->assertJSONFragment(['status'  => false]);
    }

    // 測試註冊重複帳號
    public function testRegisterFailureDuplicateEmail()
    {
        $payload = [
            'name'       => '測試用戶',
            'email'      => 'test@example.com',
            'password'   => 'password123',
            'phone'      => '0911222333',
            'postalCode' => '500',
            'address'    => '測試地址',
            'locationId' => 1,
        ];

        $result = $this
            ->withBody(json_encode($payload))
            ->post('/api/auth/register');

        $result->assertOK();
        $result->assertJSONFragment(['status' => false]);
    }
}
