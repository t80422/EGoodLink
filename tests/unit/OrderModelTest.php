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
}
