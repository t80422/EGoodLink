<?php

namespace Tests\Unit;

use App\Entities\StockholderGift;
use App\Libraries\StockholderGiftService;
use App\Models\DocumentModel;
use App\Models\OrderModel;
use App\Models\StockholderGiftsModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\Mock\MockBuilder;

class StockholderGiftServiceTest extends CIUnitTestCase
{
    protected $stockholderGiftService;
    protected $stockholderGiftsModel;
    protected $documentModel;
    protected $orderModel;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // 創建模擬對象
        $this->stockholderGiftsModel = $this->getMockBuilder(StockholderGiftsModel::class)
            ->disableOriginalConstructor()
            ->getMock();
            
        $this->documentModel = $this->getMockBuilder(DocumentModel::class)
            ->disableOriginalConstructor()
            ->getMock();
            
        $this->orderModel = $this->getMockBuilder(OrderModel::class)
            ->disableOriginalConstructor()
            ->getMock();
            
        // 創建 StockholderGiftService 的模擬對象
        // 使用反射來設置私有屬性
        $this->stockholderGiftService = new StockholderGiftService();
        $reflection = new \ReflectionClass($this->stockholderGiftService);
        
        $sgModelProperty = $reflection->getProperty('sgModel');
        $sgModelProperty->setAccessible(true);
        $sgModelProperty->setValue($this->stockholderGiftService, $this->stockholderGiftsModel);
        
        $docModelProperty = $reflection->getProperty('docModel');
        $docModelProperty->setAccessible(true);
        $docModelProperty->setValue($this->stockholderGiftService, $this->documentModel);
        
        $orderModelProperty = $reflection->getProperty('orderModel');
        $orderModelProperty->setAccessible(true);
        $orderModelProperty->setValue($this->stockholderGiftService, $this->orderModel);
    }

    /**
     * 測試當紀念品狀態是「未決定」時，顯示為「尚未公告」
     */
    public function testGiftStatusUndecidedShowsAsUndecided()
    {
        // 創建一個模擬的 StockholderGift 實體，設置 giftStatus 為 GIFT_STATUS_UNDECIDED
        $mockGift = new StockholderGift();
        $mockGift->id = 1;
        $mockGift->stockCode = 'TEST001';
        $mockGift->stockName = '測試股票';
        $mockGift->giftStatus = StockholderGift::GIFT_STATUS_UNDECIDED; // 設置為「未決定」
        
        // 模擬 formatForList 方法的返回值
        $mockFormattedData = [
            'id' => 1,
            'stockCode' => 'TEST001',
            'stockName' => '測試股票',
            'giftName' => '原有紀念品名稱', // 這個將被改寫為「尚未公告」
        ];
        
        // 設置 StockholderGift 對象的模擬行為
        $mockGift = $this->getMockBuilder(StockholderGift::class)
            ->onlyMethods(['formatForList'])
            ->getMock();
        $mockGift->method('formatForList')
            ->willReturn($mockFormattedData);
        
        // 設置對象屬性
        $mockGift->id = 1;
        $mockGift->stockCode = 'TEST001';
        $mockGift->stockName = '測試股票';
        $mockGift->giftStatus = StockholderGift::GIFT_STATUS_UNDECIDED;
        $mockGift->deadlineDate = date('Y-m-d', strtotime('+1 day'));
        $mockGift->votingDateStart = date('Y-m-d', strtotime('-1 day'));
        
        // 模擬 StockholderGiftsModel 的 getList 方法返回包含我們模擬的 StockholderGift 的結果
        $mockResult = [
            'items' => [$mockGift],
            'total' => 1,
            'page' => 1,
            'totalPages' => 1
        ];
        
        $this->stockholderGiftsModel->expects($this->once())
            ->method('getList')
            ->willReturn($mockResult);
            
        // 模擬 OrderModel 的 getEntrustCountsByStockholderGifts 方法
        $this->orderModel->expects($this->once())
            ->method('getEntrustCountsByStockholderGifts')
            ->willReturn([1 => 0]);
            
        // 模擬 DocumentModel 的 getDocCombinsBySGIds 方法
        $this->documentModel->expects($this->once())
            ->method('getDocCombinsBySGIds')
            ->willReturn([]);
            
        // 執行被測試的方法
        $result = $this->stockholderGiftService->getList([], 'frontend');
        
        // 驗證結果
        $this->assertArrayHasKey('items', $result);
        $this->assertCount(1, $result['items']);
        $this->assertArrayHasKey('giftName', $result['items'][0]);
        
        // 關鍵測試點：檢查 giftName 是否被設置為「尚未公告」
        $this->assertEquals('尚未公告', $result['items'][0]['giftName']);
    }
}
