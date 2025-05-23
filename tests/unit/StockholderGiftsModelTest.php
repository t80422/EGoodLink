<?php

namespace Tests\Unit;

use App\Models\StockholderGiftsModel;
use App\Models\OrderModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\Database\Seeds\ProductsSeeder;
use Tests\Support\Database\Seeds\StockholderGiftsSeeder;
use Tests\Support\Database\Seeds\SubAccountSeeder;
use Tests\Support\Database\Seeds\UserSeeder;
use Tests\Support\Database\Seeds\OrderSeeder;

class StockholderGiftsModelTest extends CIUnitTestCase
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
        $this->model = new StockholderGiftsModel();
    }

    /**
     * 測試獲取可訂購的股東會紀念品
     * 
     * 此測試驗證：
     * 1. getOrderable() 方法返回當前年度內、截止日期未到且有開放紀念品的股東會列表
     * 2. 確保所有返回的股東會項目都符合篩選條件
     */
    public function testGetOrderable()
    {
        // 執行被測試的方法
        $results = $this->model->getOrderable();

        // 基本驗證
        $this->assertIsArray($results, '返回結果應為陣列');

        // 取得當前年度的起始與結束日期
        $today = date('Y-m-d');
        $currentYear = date('Y');
        $startDate = $currentYear . '-01-01';
        $endDate = $currentYear . '-12-31';

        // 驗證每個返回的股東會都符合篩選條件
        foreach ($results as $result) {
            // 驗證股東會日期在當前年度內
            $this->assertGreaterThanOrEqual(
                $startDate,
                $result->sg_MeetingDate,
                "股東會日期 {$result->sg_MeetingDate} 應在當前年度內"
            );

            $this->assertLessThanOrEqual(
                $endDate,
                $result->sg_MeetingDate,
                "股東會日期 {$result->sg_MeetingDate} 應在當前年度內"
            );

            // 驗證代領截止日未到期
            $this->assertGreaterThanOrEqual(
                $today,
                $result->sg_DeadlineDate,
                "代領截止日 {$result->sg_DeadlineDate} 應未到期"
            );

            // 驗證投票開始日期已經開始
            $this->assertLessThanOrEqual(
                $today,
                $result->sg_VotingDateStart,
                "投票開始日 {$result->sg_VotingDateStart} 應小於或等於今天"
            );

            // 驗證投票結束日期未到期
            $this->assertGreaterThanOrEqual(
                $today,
                $result->sg_VotingDateEnd,
                "投票結束日 {$result->sg_VotingDateEnd} 應大於或等於今天"
            );

            // 驗證紀念品狀態大於或等於 2
            $this->assertGreaterThanOrEqual(
                2,
                $result->sg_GiftStatus,
                "紀念品狀態 {$result->sg_GiftStatus} 應大於或等於 2"
            );
        }
    }
}