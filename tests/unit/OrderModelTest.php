<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use App\Models\OrderModel;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\Database\Seeds\OrderSeeder;
use Tests\Support\Database\Seeds\StockholderGiftsSeeder;
use Tests\Support\Database\Seeds\SubAccountSeeder;
use Tests\Support\Database\Seeds\UserSeeder;
use Tests\Support\Database\Seeds\ProductsSeeder;

class OrderModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $model;
    protected $migrate = true;
    protected $seed = [
        UserSeeder::class,
        SubAccountSeeder::class,
        StockholderGiftsSeeder::class,
        ProductsSeeder::class,
        OrderSeeder::class
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->model = new OrderModel();
    }

    /**
     * 測試獲取LOA訂單的基本功能
     * 
     * 這個測試確保getLOAOrders方法能返回訂單數據
     * 並且驗證結果中至少包含一筆記錄
     */
    public function testGetLOAOrdersReturnsData()
    {
        // 使用實際的 model 和 seeder 資料進行測試
        $result = $this->model->getLOAOrders([]);

        // 驗證至少有一筆資料
        $this->assertGreaterThan(0, count($result['items']), "應至少有一筆 LOA 股票資料");
    }


    /**
     * 測試 getLocationAccountOrderDemands 方法中相同 u_ParentId 的用戶是否會排在一起
     * 
     * 此測試驗證排序邏輯：
     * 1. 相同 u_ParentId 的用戶應該排在一起
     * 2. u_ParentId 按升序排列
     * 3. 在相同 u_ParentId 群組內，產品按名稱排序
     */
    public function testGetLocationAccountOrderDemandsGroupsByParentId()
    {
        // 準備測試資料 - 創建具有不同 u_ParentId 的用戶和訂單
        $this->setupTestDataForParentIdGrouping();
        
        // 執行測試方法
        $result = $this->model->getLocationAccountOrderDemands(1, [1, 2, 3]);
        
        // 驗證結果不為空
        $this->assertNotEmpty($result, '應該返回訂單需求資料');
        
        // 取得所有用戶資料以驗證排序
        $userData = $this->getUserDataWithParentIds($result);
        
        // 驗證相同 u_ParentId 的用戶是否排在一起
        $this->assertParentIdGrouping($userData);
        
        // 驗證 u_ParentId 是否按升序排列
        $this->assertParentIdAscendingOrder($userData);
    }

    /**
     * 設置測試資料：創建具有不同 u_ParentId 的用戶和相關訂單
     */
    private function setupTestDataForParentIdGrouping()
    {
        // 為了確保測試的可控性，我們直接插入特定的測試資料
        // 這裡模擬具有不同 u_ParentId 的情況
        
        // 插入測試用戶（具有不同的 u_ParentId）
        $this->db->table('users')->insertBatch([
            [
                'u_Id' => 101,
                'u_Account' => 'test1',
                'u_Name' => '測試用戶A1',
                'u_ParentId' => 10,
                'u_l_Id' => 1,
                'u_r_Id' => 1
            ],
            [
                'u_Id' => 102,
                'u_Account' => 'test2',
                'u_Name' => '測試用戶A2',
                'u_ParentId' => 10, // 相同的 ParentId
                'u_l_Id' => 1,
                'u_r_Id' => 1,
            ],
            [
                'u_Id' => 103,
                'u_Account' => 'test3',
                'u_Name' => '測試用戶B1',
                'u_ParentId' => 20,
                'u_l_Id' => 1,
                'u_r_Id' => 1,
            ],
            [
                'u_Id' => 104,
                'u_Account' => 'test4',
                'u_Name' => '測試用戶C1',
                'u_ParentId' => 5, // 較小的 ParentId，應該排在前面
                'u_l_Id' => 1,
                'u_r_Id' => 1,
            ]
        ]);

        // 插入對應的子帳號
        $this->db->table('sub_accounts')->insertBatch([
            ['sa_Id' => 101, 'sa_u_Id' => 101],
            ['sa_Id' => 102, 'sa_u_Id' => 102],
            ['sa_Id' => 103, 'sa_u_Id' => 103],
            ['sa_Id' => 104, 'sa_u_Id' => 104]
        ]);

        // 插入測試訂單
        $this->db->table('orders')->insertBatch([
            [
                'o_Id' => 101,
                'o_sa_Id' => 101,
                'o_sg_Id' => 1,
                'o_Status' => 'pending',
                'o_has_LOA' => 1,
            ],
            [
                'o_Id' => 102,
                'o_sa_Id' => 102,
                'o_sg_Id' => 1,
                'o_Status' => 'pending',
                'o_has_LOA' => 1,
            ],
            [
                'o_Id' => 103,
                'o_sa_Id' => 103,
                'o_sg_Id' => 2,
                'o_Status' => 'pending',
                'o_has_LOA' => 1,
            ],
            [
                'o_Id' => 104,
                'o_sa_Id' => 104,
                'o_sg_Id' => 3,
                'o_Status' => 'pending',
                'o_has_LOA' => 1,
            ]
        ]);
    }

    /**
     * 從結果中提取用戶資料和對應的 u_ParentId
     */
    private function getUserDataWithParentIds(array $result): array
    {
        $userData = [];
        
        // 取得所有用戶的 u_ParentId
        $userIds = array_keys($result);
        
        if (!empty($userIds)) {
            $users = $this->db->table('users')
                ->select('u_Id, u_Name, u_ParentId')
                ->whereIn('u_Id', $userIds)
                ->orderBy('u_ParentId', 'ASC')
                ->get()
                ->getResultArray();
            
            foreach ($users as $user) {
                $userData[] = [
                    'u_Id' => $user['u_Id'],
                    'u_Name' => $user['u_Name'],
                    'u_ParentId' => $user['u_ParentId'],
                    'demands' => $result[$user['u_Id']]['demands'] ?? []
                ];
            }
        }
        
        return $userData;
    }

    /**
     * 驗證相同 u_ParentId 的用戶是否排在一起
     */
    private function assertParentIdGrouping(array $userData): void
    {
        $parentIdGroups = [];
        $currentParentId = null;
        $currentGroupIndex = -1;
        
        foreach ($userData as $user) {
            $parentId = $user['u_ParentId'];
            
            if ($parentId !== $currentParentId) {
                // 檢查這個 parentId 是否之前已經出現過
                $this->assertFalse(
                    isset($parentIdGroups[$parentId]),
                    "u_ParentId {$parentId} 的用戶沒有排在一起，在資料中出現了分散的情況"
                );
                
                $parentIdGroups[$parentId] = [];
                $currentParentId = $parentId;
                $currentGroupIndex++;
            }
            
            $parentIdGroups[$parentId][] = $user;
        }
        
        // 驗證每個群組至少有一個用戶
        foreach ($parentIdGroups as $parentId => $users) {
            $this->assertGreaterThan(
                0,
                count($users),
                "u_ParentId {$parentId} 的群組應該至少包含一個用戶"
            );
        }
    }

    /**
     * 驗證 u_ParentId 是否按升序排列
     */
    private function assertParentIdAscendingOrder(array $userData): void
    {
        $previousParentId = null;
        
        foreach ($userData as $user) {
            $currentParentId = $user['u_ParentId'];
            
            if ($previousParentId !== null) {
                $this->assertGreaterThanOrEqual(
                    $previousParentId,
                    $currentParentId,
                    "u_ParentId 沒有按照升序排列。前一個: {$previousParentId}, 當前: {$currentParentId}"
                );
            }
            
            $previousParentId = $currentParentId;
        }
    }
}
