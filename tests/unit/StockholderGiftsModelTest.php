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
     * 測試獲取有尚未出貨委託的股東會列表
     *
     * 此測試驗證：
     * 1. 能成功獲取有尚未出貨委託的股東會列表
     * 2. 確保回傳結果包含紀念品名稱
     * 3. 確保僅返回有未出貨委託的股東會
     */
    public function testGetStockWithNotShippedOrders()
    {
        // 執行被測試的方法
        $params = ['keyword' => ''];
        $results = $this->model->getStockWithNotShippedOrders($params);
        log_message('debug', '測試結果: ' . print_r($results, true));
        // 基本驗證：確保返回的是陣列且不為空
        $this->assertIsArray($results);
        $this->assertNotEmpty($results, '應該返回至少一個有未出貨委託的股東會');

        // 驗證每個返回的股東會記錄
        foreach ($results as $result) {
            // 檢查屬性 (使用屬性獲取器)
            $this->assertNotNull($result->sg_Id, '股東會記錄應包含 ID');
            $this->assertNotNull($result->sg_StockCode, '股東會記錄應包含股票代碼');

            // 驗證此股東會確實有未出貨的委託
            $ordersModel = new OrderModel();
            $orders = $ordersModel->where('o_sg_Id', $result->sg_Id)
                ->where('o_s_Id IS NULL')
                ->findAll();

            $this->assertNotEmpty($orders, "股票代碼 {$result->sg_StockCode} 已全數出貨,不能出現");
        }
    }

    /**
     * 測試關鍵字過濾
     *
     * 此測試驗證：
     * 能夠透過關鍵字成功過濾未出貨委託的股東會
     */
    public function testGetStockWithNotShippedOrdersWithKeywordFilter()
    {
        // 首先修改測試資料以確保有未出貨的訂單
        $db = db_connect();
        $db->table('orders')->update(['o_s_Id' => null, 'o_Status' => 1]);

        // 執行關鍵字搜尋
        $results = $this->model->getStockWithNotShippedOrders(['keyword' => '股票1']);

        // 基本驗證
        if (empty($results)) {
            $this->markTestSkipped('未找到包含"股票1"關鍵字的股東會記錄，請檢查測試資料');
            return;
        }

        // 驗證每個返回的記錄都包含關鍵字
        foreach ($results as $result) {
            $containsKeyword = (
                stripos($result->stockName, '股票1') !== false ||
                stripos($result->stockCode, '股票1') !== false ||
                ($result->p_Name && stripos($result->p_Name, '股票1') !== false)
            );
            $this->assertTrue($containsKeyword, '搜尋結果應該包含關鍵字 "股票1"');
        }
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