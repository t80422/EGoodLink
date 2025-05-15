<?php

namespace Tests\Unit;

use App\Libraries\ShipmentService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\Database\Seeds\GetShippableUsersTestSeeder;

class ShipmentServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $shipmentService;
    protected $migrate = true;
    protected $seed = GetShippableUsersTestSeeder::class;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->shipmentService = new ShipmentService();
    }

    /**
     * 測試1: 正常情況 - 充足庫存
     */
    public function testGetShippableUsersWithSufficientInventory()
    {
        // 測試情境 1: 充足庫存
        $sgIds = [1]; // 股東會1有充足庫存，能滿足所有用戶
          // 調用被測試方法
        $result = $this->shipmentService->getShippableUsers($sgIds);
        
        // 檢查結果
        $this->assertArrayHasKey(101, $result, '用戶101應該可以出貨');
        $this->assertArrayHasKey(102, $result, '用戶102應該可以出貨');
        $this->assertEquals(['name' => '測試用戶1', 'phone' => '0912345678'], $result[101], '應包含用戶101的資訊');
        $this->assertEquals(['name' => '測試用戶2', 'phone' => '0923456789'], $result[102], '應包含用戶102的資訊');
    }
    
    /**
     * 測試2: 庫存不足情況
     */
    public function testGetShippableUsersWithInsufficientInventory()
    {
        // 測試情境 2: 庫存不足
        $sgIds = [2]; // 股東會2庫存不足 (庫存1，用戶1需要1個，用戶2需要2個，總需要6個)
          // 調用被測試方法
        $result = $this->shipmentService->getShippableUsers($sgIds);
        
        // 檢查結果 - 只有用戶1應該可以出貨，因為用戶2需求超過庫存
        $this->assertArrayHasKey(101, $result, '用戶101應該可以出貨');
        $this->assertArrayNotHasKey(102, $result, '用戶102不應該可以出貨，因為庫存不足');
        $this->assertEquals(['name' => '測試用戶1', 'phone' => '0912345678'], $result[101], '應包含用戶101的資訊');
    }
}
