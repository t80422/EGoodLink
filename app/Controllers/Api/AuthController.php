<?php

namespace App\Controllers\Api;

use App\Libraries\AuthService;
use App\Libraries\JWTService;
use Exception;
use App\Models\UserModel;
// 認證
class AuthController extends BaseApiController
{
    private $authSer;
    private $userModel;
    private $jwtSer;

    public function __construct()
    {
        $this->authSer = new AuthService();
        $this->userModel = new UserModel();
        $this->jwtSer = new JWTService();
    }

    // 登入
    public function login()
    {
        try {
            $account = $this->request->getVar('email');
            $password = $this->request->getVar('password');

            if (empty($account) || empty($password)) {
                return $this->errorResponse('請輸入帳號和密碼');
            }

            $result = $this->authSer->login($account, $password);

            if($result['user']['status'] == 0) {
                return $this->errorResponse('帳號已停用');
            }

            return $this->successResponse('', $result);
        } catch (\Exception $e) {
            return $this->errorResponse('登入時發生錯誤', $e);
        }
    }

    // 後台登入
    public function login_backend()
    {
        try {
            $account = $this->request->getVar('email');
            $password = $this->request->getVar('password');

            if (empty($account) || empty($password)) {
                return $this->errorResponse('請輸入帳號和密碼');
            }
            
            $result = $this->authSer->login($account, $password);

            if ($result['user']['roleId'] != 1 && $result['user']['roleId'] != 2) {
                return $this->errorResponse('無權限訪問');
            }

            if($result['user']['status'] == 0) {
                return $this->errorResponse('帳號已停用');
            }

            return $this->successResponse('', $result);
        } catch (\Exception $e) {
            return $this->errorResponse('登入時發生錯誤', $e);
        }
    }

    // E股投-登入
    public function login_autoVote()
    {
        try {
            $account = $this->request->getVar('email');
            $password = $this->request->getVar('password');

            if (empty($account) || empty($password)) {
                return $this->errorResponse('請輸入帳號和密碼');
            }

            $result = $this->authSer->login($account, $password);

            if(!$result['user']['canAutoVote']) {
                return $this->errorResponse('無權限訪問');
            }

            if($result['user']['status'] == 0) {
                return $this->errorResponse('帳號已停用');
            }

            return $this->successResponse('', $result);
        } catch (Exception $e) {
            return $this->errorResponse('E股投-登入錯誤', $e);
        }
    }

    // 驗證電子郵件
    public function verifyEmail($token = null)
    {
        try {
            if (empty($token)) {
                return $this->errorResponse('無效的驗證碼');
            }

            $this->authSer->verifyEmail($token);

            return $this->successResponse('驗證成功!');
        } catch (\Exception $e) {
            return $this->errorResponse('驗證郵件時發生錯誤', $e);
        }
    }

    // 重新發送郵件
    public function resendVerification()
    {
        try {
            $email = $this->request->getVar('email');

            if (empty($email)) {
                return $this->errorResponse('請提供電子郵件');
            }

            $this->authSer->resendVerification($email);

            return $this->successResponse('驗證郵件已重新發送,請檢查您的信箱');
        } catch (\Exception $e) {
            return $this->errorResponse('重新發送郵件時發生錯誤', $e);
        }
    }

    // 請求重置密碼
    public function requestPasswordReset()
    {
        try {
            $email = $this->request->getVar('email');

            if (empty($email)) {
                return $this->errorResponse('請提供電子郵件');
            }

            $this->authSer->requestPwdReset($email);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('請求重置密碼時發生錯誤', $e);
        }
    }

    // 驗證重置令牌
    public function verifyResetToken($token)
    {
        try {
            if (empty($token)) {
                return $this->errorResponse('未提供token');
            }

            $this->authSer->verifyResetToken($token);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('驗證重置令牌時發生錯誤', $e);
        }
    }

    // 重置密碼
    public function resetPassword($token)
    {
        try {
            $password = $this->request->getVar('password');

            if (empty($password)) {
                return $this->errorResponse('請提供密碼');
            }

            $this->authSer->resetPassword($token, $password);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('重置密碼時發生錯誤', $e);
        }
    }

    // 重設密碼
    public function resetPassword_backend()
    {
        try {
            $email = $this->request->getVar('email');
            $password = $this->request->getVar('password');

            if (empty($email) || empty($password)) {
                return $this->errorResponse('請提供電子郵件和密碼');
            }

            $user = $this->userModel->getByEmail($email);

            if (!$user) {
                return $this->errorResponse('找不到使用者');
            }

            $this->userModel->resetPsw($user->id, $password);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('重設密碼時發生錯誤', $e);
        }
    }

    // 取得所有功能
    public function getFeatures()
    {
        try {
            $datas = $this->authSer->getAllFeatures();

            return $this->successResponse('', $datas);
        } catch (Exception $e) {
            return $this->errorResponse('取得所有功能失敗', $e);
        }
    }

    // 取得角色的功能權限
    public function getRoleFeatures($roleId = null)
    {
        try {
            if (!$roleId) {
                return $this->errorResponse('未提供角色Id');
            }

            $features = $this->authSer->getRoleFeatures($roleId);

            return $this->successResponse('', $features);
        } catch (Exception $e) {
            return $this->errorResponse('取得角色的功能權限發生錯誤', $e);
        }
    }

    // 更新角色功能權限
    public function updateRoleFeatures($roleId = null)
    {
        try {
            if (!$roleId) {
                return $this->errorResponse('未提供角色ID');
            }

            $featureIds = $this->request->getVar('featureIds');

            if (!is_array($featureIds)) {
                return $this->errorResponse('無效的功能ID列表');
            }

            $this->authSer->updateRoleFeatures($roleId, $featureIds);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('更新角色功能權限失敗', $e);
        }
    }

    // 刷新 JWT Token
    public function refreshToken()
    {
        try {
            // 從請求頭中獲取 Authorization 標頭
            $authHeader = $this->request->getHeaderLine('Authorization');
            
            // 檢查是否提供了有效的 Bearer Token
            if (empty($authHeader) || !preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                return $this->errorResponse('未提供令牌');
            }
            
            $token = $matches[1];
            
            // 使用 JWTService 刷新令牌
            $newToken = $this->jwtSer->refreshToken($token);
            
            return $this->successResponse('令牌已更新', [
                'token' => $newToken
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('刷新令牌失敗', $e);
        }
    }
    
}
