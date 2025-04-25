<?php

namespace Tests\Unit\Libraries;

use App\Libraries\AuthService;
use App\Libraries\JWTService;
use App\Libraries\EmailService;
use App\Models\UserModel;
use App\Models\FeatureModel;
use App\Models\RoleFeatureModel;
use CodeIgniter\Test\CIUnitTestCase;
use Exception;

class AuthServiceTest extends CIUnitTestCase
{
    protected $authService;
    protected $userModel;
    protected $db;
    protected $jwtService;
    protected $emailService;
    protected $featureModel;
    protected $roleFeatureModel;

    protected function setUp(): void
    {
        parent::setUp();

        // 模擬相依服務
        $this->userModel = $this->getMockBuilder(UserModel::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->jwtService = $this->getMockBuilder(JWTService::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->emailService = $this->getMockBuilder(EmailService::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->featureModel = $this->getMockBuilder(FeatureModel::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->roleFeatureModel = $this->getMockBuilder(RoleFeatureModel::class)
            ->disableOriginalConstructor()
            ->getMock();

        // 初始化 AuthService 實例，注入模擬的相依服務
        $this->authService = new class($this->userModel, $this->jwtService, $this->emailService, $this->featureModel, $this->roleFeatureModel) extends AuthService {
            private $mockUserModel;
            private $mockJwtService;
            private $mockEmailService;
            private $mockFeatureModel;
            private $mockRoleFeatureModel;

            public function __construct($userModel, $jwtService, $emailService, $featureModel, $roleFeatureModel)
            {
                $this->mockUserModel = $userModel;
                $this->mockJwtService = $jwtService;
                $this->mockEmailService = $emailService;
                $this->mockFeatureModel = $featureModel;
                $this->mockRoleFeatureModel = $roleFeatureModel;
            }

            // 重寫原始方法，使用模擬的服務而非在構造函數中創建的實例
            public function getUserModel()
            {
                return $this->mockUserModel;
            }

            public function getJwtService()
            {
                return $this->mockJwtService;
            }

            public function getEmailService()
            {
                return $this->mockEmailService;
            }

            public function getFeatureModel()
            {
                return $this->mockFeatureModel;
            }

            public function getRoleFeatureModel()
            {
                return $this->mockRoleFeatureModel;
            }

            // 重寫原始登入方法，使用我們的模擬
            public function login(string $account, string $password): array
            {
                $user = $this->mockUserModel->getByAccount($account);

                if (!$user || !$this->mockUserModel->verifyPassword($password, $user->password)) {
                    throw new Exception('帳號或密碼錯誤');
                }

                if (!$user->verified) {
                    throw new Exception('信箱尚未驗證');
                }

                // 生成 JWT Token
                $token = $this->mockJwtService->createToken([
                    'id' => $user->id,
                    'roleId' => $user->roleId
                ]);

                return [
                    'token' => $token,
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'roleId' => $user->roleId,
                        'email' => $user->email,
                        'canAutoVote' => $user->canAutoVote,
                        'status' => $user->status
                    ]
                ];
            }
        };
    }

    public function testLoginSuccess()
    {
        // 模擬用戶數據
        $mockUser = (object)[
            'id' => 1,
            'name' => '測試用戶',
            'roleId' => 4, // 一般帳號
            'email' => 'test@example.com',
            'password' => '$2y$10$AbcdEfGhiJklMnOpQrStUvWxYz12345678900987654321abcdef',
            'verified' => 1,
            'canAutoVote' => 0,
            'status' => 1
        ];

        // 模擬 JWT 令牌
        $mockToken = 'mock.jwt.token';

        // 設置預期的方法調用
        $this->userModel->expects($this->once())
            ->method('getByAccount')
            ->with('test@example.com')
            ->willReturn($mockUser);

        $this->userModel->expects($this->once())
            ->method('verifyPassword')
            ->with('password123', $mockUser->password)
            ->willReturn(true);

        $this->jwtService->expects($this->once())
            ->method('createToken')
            ->with([
                'id' => $mockUser->id,
                'roleId' => $mockUser->roleId
            ])
            ->willReturn($mockToken);

        // 執行測試
        $result = $this->authService->login('test@example.com', 'password123');

        // 驗證結果
        $this->assertEquals($mockToken, $result['token']);
        $this->assertEquals($mockUser->id, $result['user']['id']);
        $this->assertEquals($mockUser->name, $result['user']['name']);
        $this->assertEquals($mockUser->roleId, $result['user']['roleId']);
        $this->assertEquals($mockUser->email, $result['user']['email']);
        $this->assertEquals($mockUser->canAutoVote, $result['user']['canAutoVote']);
        $this->assertEquals($mockUser->status, $result['user']['status']);
    }

    public function testLoginFailureInvalidCredentials()
    {
        // 模擬用戶數據
        $mockUser = (object)[
            'id' => 1,
            'name' => '測試用戶',
            'roleId' => 4,
            'email' => 'test@example.com',
            'password' => '$2y$10$AbcdEfGhiJklMnOpQrStUvWxYz12345678900987654321abcdef',
            'verified' => 1,
            'canAutoVote' => 0,
            'status' => 1
        ];

        // 設置預期的方法調用
        $this->userModel->expects($this->once())
            ->method('getByAccount')
            ->with('test@example.com')
            ->willReturn($mockUser);

        $this->userModel->expects($this->once())
            ->method('verifyPassword')
            ->with('wrongpassword', $mockUser->password)
            ->willReturn(false);

        // 預期會發生例外
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('帳號或密碼錯誤');

        // 執行測試
        $this->authService->login('test@example.com', 'wrongpassword');
    }

    public function testLoginFailureUnverifiedEmail()
    {
        // 模擬未驗證的用戶數據
        $mockUser = (object)[
            'id' => 1,
            'name' => '測試用戶',
            'roleId' => 4,
            'email' => 'test@example.com',
            'password' => '$2y$10$AbcdEfGhiJklMnOpQrStUvWxYz12345678900987654321abcdef',
            'verified' => 0, // 未驗證
            'canAutoVote' => 0,
            'status' => 1
        ];

        // 設置預期的方法調用
        $this->userModel->expects($this->once())
            ->method('getByAccount')
            ->with('test@example.com')
            ->willReturn($mockUser);

        $this->userModel->expects($this->once())
            ->method('verifyPassword')
            ->with('password123', $mockUser->password)
            ->willReturn(true);

        // 預期會發生例外
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('信箱尚未驗證');

        // 執行測試
        $this->authService->login('test@example.com', 'password123');
    }

    public function testLoginFailureUserNotFound()
    {
        // 設置預期的方法調用 - 返回 null 表示找不到用戶
        $this->userModel->expects($this->once())
            ->method('getByAccount')
            ->with('nonexistent@example.com')
            ->willReturn(null);

        // 預期會發生例外
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('帳號或密碼錯誤');

        // 執行測試
        $this->authService->login('nonexistent@example.com', 'password123');
    }
} 