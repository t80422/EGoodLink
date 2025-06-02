<?php

namespace App\Libraries;

use App\Models\UserModel;
use App\Models\SubAccountModel;
use App\Models\StockholderGiftsModel;
use Exception;
use App\Libraries\VoteStorageService;

class EVoteService
{
    protected $userModel;
    protected $subAccountModel;
    protected $sgModel;
    protected $voteStorage;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->subAccountModel = new SubAccountModel();
        $this->sgModel = new StockholderGiftsModel();
        $this->voteStorage = new VoteStorageService();
    }

    /**
     * 獲取指定用戶管轄範圍內所有尚未投票但有發放紀念品的股票列表
     *
     * @param int $userId 用戶ID
     * @return array 結果列表
     */
    public function getUserPendingVotes(int $userId): array
    {
        try {
            // 步驟1: 定義搜尋範圍並初步過濾使用者 (包含自身和下層，排除自動投票的用戶)
            $userIds = $this->getUserHierarchy($userId);

            if (empty($userIds)) {
                return [];
            }

            // 步驟2: 查找相關子帳號
            $subAccounts = $this->getSubAccountsByUserIds($userIds);

            if (empty($subAccounts)) {
                return [];
            }

            // 步驟3: 找出所有相關的股東會 (在有效投票期間內且有發放紀念品)
            $stockholderGifts = $this->sgModel->getActiveStockholderGifts();

            if (empty($stockholderGifts)) {
                return [];
            }

            // 步驟4: 檢查子帳號投票狀態並篩選
            $result = $this->checkVoteStatusAndFilterResults($subAccounts, $stockholderGifts);

            return $result??[];
        } catch (Exception $e) {
            throw new Exception('獲取待投票列表發生錯誤: ' . $e->getMessage());
        }
    }

    /**
     * 獲取指定用戶ID下管轄的所有用戶ID，根據用戶角色決定搜索範圍
     * 
     * @param int $userId 觸發用戶的ID
     * @return array 用戶ID列表
     */
    private function getUserHierarchy(int $userId): array
    {
        $user = $this->userModel->find($userId);
        if (!$user) {
            return [];
        }

        $result = [];

        // 根據用戶角色決定搜索範圍
        switch ($user->u_r_Id) {
            case 1: // 管理者帳號
            case 2: // 據點帳號
                // 查找該據點底下的所有群組帳號(u_CanAutoVote=0)
                $this->findGroupUsersByLocation($user->u_l_Id, $result);
                break;
            
            case 3: // 群組帳號
                $result[] = $userId; // 添加群組帳號自身ID
                // 查找該群組帳號底下的所有一般帳號(u_CanAutoVote=0)
                $this->findNormalUsersByParent($userId, $result);
                break;
            
            case 4: // 一般帳號 - 只找出自己
                $result[] = $userId; // 添加一般帳號自身ID
                break;
        }

        return $result;
    }

    /**
     * 查找指定據點底下所有非自動投票的群組帳號及其下級一般帳號
     * 以及直接屬於該據點的一般帳號
     * 
     * @param int $locationId 據點ID
     * @param array &$result 保存結果的引用陣列
     */
    private function findGroupUsersByLocation(int $locationId, array &$result): void
    {
        // 找出該據點的管理者帳號和據點帳號
        $adminAndLocationUsers = $this->userModel->findAdminAndLocationUsersByLocation($locationId);
        if (!empty($adminAndLocationUsers)) {
            foreach ($adminAndLocationUsers as $user) {
                // 確保觸發者的ID被正確加入（在這裡添加觸發者ID，避免重複添加）
                $userId = $user->u_Id;
                if (!in_array($userId, $result)) {
                    $result[] = $userId;
                }
            }
        }
        
        // 找出該據點底下所有非自動投票的群組帳號
        $groupUsers = $this->userModel->findNonAutoVoteGroupUsersByLocation($locationId);
        
        // 處理群組帳號及其下屬的一般帳號
        if (!empty($groupUsers)) {
            foreach ($groupUsers as $groupUser) {
                $result[] = $groupUser->u_Id;
                
                // 找出該群組帳號底下所有非自動投票的一般帳號
                $this->findNormalUsersByParent($groupUser->u_Id, $result);
            }
        }
        
        // 找出直接屬於該據點但沒有加入群組的一般帳號
        $directNormalUsers = $this->userModel->findDirectNormalUsersByLocation($locationId);
            
        if (!empty($directNormalUsers)) {
            foreach ($directNormalUsers as $normalUser) {
                $result[] = $normalUser->u_Id;
            }
        }
    }

    /**
     * 查找指定父級用戶底下所有非自動投票的一般帳號
     * 
     * @param int $parentId 父級用戶ID
     * @param array &$result 保存結果的引用陣列
     */
    private function findNormalUsersByParent(int $parentId, array &$result): void
    {
        // 找出該父級用戶底下所有非自動投票的一般帳號
        $normalUsers = $this->userModel->findNonAutoVoteNormalUsersByParent($parentId);
        
        if (empty($normalUsers)) {
            return;
        }
        
        foreach ($normalUsers as $normalUser) {
            $result[] = $normalUser->u_Id;
        }
    }

    /**
     * 獲取指定用戶ID列表下的所有子帳號
     * 
     * @param array $userIds 用戶ID列表
     * @return array 子帳號列表
     */
    private function getSubAccountsByUserIds(array $userIds): array
    {
        if (empty($userIds)) {
            return [];
        }

        return $this->subAccountModel->findByUserIds($userIds);
    }

    /**
     * 檢查子帳號的投票狀態，並篩選出未投票的股東會
     * 
     * @param array $subAccounts 子帳號列表
     * @param array $stockholderGifts 股東會列表
     * @return array 結果列表
     */
    private function checkVoteStatusAndFilterResults(array $subAccounts, array $stockholderGifts): array
    {
        $result = [];
        
        // 檢查每個子帳號對每個股東會的投票狀態
        foreach ($subAccounts as $subAccount) {
            $idCardNum = $subAccount->idCardNum;

            if (empty($idCardNum)) {
                continue;
            }

            $stocks = [];
            
            foreach ($stockholderGifts as $gift) {
                // 檢查是否存在
                if (!$this->voteStorage->hasVoteImg($subAccount->idCardNum, $gift->sg_StockCode)) {
                    $stocks[] = [
                        'sgId' => $gift->id,
                        'stockCode' => $gift->sg_StockCode,
                        'stockName' => $gift->sg_StockName
                    ];
                }
            }
            //edit by kevin 20250531
			// 根據 stockCode 排序（升序）
			array_multisort(array_column($stocks, "stockCode"), SORT_ASC, $stocks);

            // 只有當有未投票的股票時才添加此身分證字號
            if (!empty($stocks)) {
                $result[] = [
                    'saId' => $subAccount->id,
                    'saName' => $subAccount->name,
                    'idCardNum' => $idCardNum,
                    'stocks' => $stocks
                ];
            }
        }
        
        return $result;
    }
    
    /**
     * 依據子帳號ID取得子帳號資料
     * 
     * @param int $saId 子帳號ID
     * @return object|null 子帳號Entity物件或null
     */
    public function getSubAccount(int $saId)
    {
        return $this->subAccountModel->find($saId);
    }
    
    /**
     * 依據股東會禮品ID取得股東會禮品資料
     * 
     * @param int $sgId 股東會禮品ID
     * @return object|null 股東會禮品Entity物件或null
     */
    public function getStockholderGift(int $sgId)
    {
        return $this->sgModel->find($sgId);
    }
}
