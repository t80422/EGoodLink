<?php

namespace App\Libraries;

use App\Entities\SubAccount;
use App\Models\SubAccountModel;
use App\Models\UserModel;
use Exception;

class SubAccountService
{
    protected $saModel;
    protected $userModel;

    public function __construct()
    {
        $this->saModel = new SubAccountModel();
        $this->userModel = new UserModel();
    }

    public function createSubAccount(array $data)
    {
        if ($this->saModel->isIdCardNumExists($data['idCardNum'])) {
            throw new Exception('此身份證字號已存在');
        }

        $subAccount = new SubAccount($data);
        if(!$this->saModel->insert($subAccount)){
            // 獲取驗證錯誤
            $errors = $this->saModel->errors();
            if (!empty($errors)) {
                // 如果有驗證錯誤，將其格式化為可讀字符串
                $errorMessage = '';
                foreach ($errors as $field => $error) {
                    $errorMessage .= $error . "; ";
                }
                throw new Exception('新增失敗: ' . $errorMessage);
            }
            
            // 獲取資料庫錯誤
            $dbError = $this->saModel->db->error();
            if (!empty($dbError) && $dbError['code'] !== 0) {
                // 資料庫錯誤
                throw new Exception('新增失敗: 資料庫錯誤 - [' . $dbError['code'] . '] ' . $dbError['message']);
            }
            
            // 如果沒有具體錯誤信息，記錄輸入資料以協助調試
            log_message('error', '子帳號新增失敗，輸入資料: ' . json_encode($data));
            throw new Exception('新增失敗');
        }
    }

    public function updateSubAccount(int $id, array $data, ?int $userId = null)
    {
        $subAccount = $this->saModel->find($id);

        if (!$subAccount) {
            throw new Exception('找不到指定資料');
        }

        if ($userId && (int)$subAccount->userId !== $userId) {
            throw new Exception('無權限編輯此子帳號');
        }

        $subAccount->fill($data);

        $this->saModel->update($id, $subAccount);
    }

    public function deleteSubAccount(int $id)
    {
        $subAccount = $this->saModel->find($id);

        if (!$subAccount) {
            throw new Exception('找不到指定資料');
        }

        $this->saModel->delete($id);
    }

    /**
     * 獲取子帳號列表
     * 
     * @param int $userId 用戶ID
     * @param array $params 查詢參數
     * @param bool $isAdmin 是否為管理員查詢
     * @param int|null $roleId 用戶角色ID
     * @return array 子帳號列表結果
     * @throws Exception
     */
    public function getList(int $userId, array $params = [], bool $isAdmin = false, ?int $roleId = null): array
    {
        if ($isAdmin) {
            $userModel = new UserModel();

            if (!$userModel->find($userId)) {
                throw new Exception('找不到指定資料');
            }
        }

        // 如果是群組帳號(roleId=3)，需要查詢群組下所有一般帳號的子帳號
        if ($roleId === 3) {
            // 獲取當前群組下的所有一般帳號ID
            $memberUsers = $this->userModel->getMemberIdsByGroupId($userId);
            $memberIds = array_column($memberUsers, 'id');

            // 將群組自身ID也加入查詢列表
            $memberIds[] = $userId;
            
            // 使用IN查詢多個用戶的子帳號
            return $this->saModel->getListByUserIds($memberIds, $params);
        } else {
            // 對非群組帳號，維持原有邏輯
            return $this->saModel->getList($userId, $params);
        }
    }

    public function getDetail(int $id, ?int $userId = null): SubAccount
    {
        $subAccount = $this->saModel->find($id);

        if (!$subAccount) {
            throw new Exception('找不到指定資料');
        }

        if ($userId && (int)$subAccount->userId !== $userId) {
            throw new Exception('無權限查看此子帳號');
        }

        return $subAccount;
    }
}
