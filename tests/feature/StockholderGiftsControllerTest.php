<?php

namespace Tests\Feature\Controllers;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\Database\Seeds\UserSeeder;
use Tests\Support\Database\Seeds\StockholderGiftsSeeder;
use Tests\Support\Database\Seeds\DocumentsSeeder;
use Tests\Support\Database\Seeds\DocumentCombinationsSeeder;
use Tests\Support\Database\Seeds\ProductsSeeder;

class StockholderGiftsControllerTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $seed = [
        UserSeeder::class,
        StockholderGiftsSeeder::class,
        DocumentsSeeder::class,
        DocumentCombinationsSeeder::class,
        ProductsSeeder::class,
    ];
    protected $basePath = ROOTPATH . 'tests/_support/Database/';

    protected function setUp(): void
    {
        parent::setUp();
    }

    // 取得股東會資訊列表，帶年份篩選
    public function testIndexWithYearFilter()
    {
        $year = date('Y');
        $result = $this->get("/api/stockholder-gifts?year={$year}");

        $result->assertOK();
        $body = json_decode($result->getJSON(), true);
        $items = $body['data']['items'];
        foreach ($items as $item) {
            $this->assertStringStartsWith((string)$year, $item['meetingDate']);
        }
    }

    // 取得股東會資訊列表，帶關鍵字搜尋
    public function testIndexWithKeywordFilter()
    {
        $result = $this->get("/api/stockholder-gifts?keyword=股票1");

        $result->assertOK();
        $body = json_decode($result->getJSON(), true);
        $items = $body['data']['items'];
        $this->assertNotEmpty($items);
        foreach ($items as $item) {
            $this->assertStringContainsString('股票1', $item['stockName']);
        }
    }

    // 歷年紀念品
    public function testGetHistoricalGifts()
    {
        // 使用 Seed 中第一筆資料的股票代碼
        $stockCode = 'STK001';
        $result = $this->get("/api/history?stockCode={$stockCode}");

        $result->assertOK();
        $body = json_decode($result->getJSON(), true);
        $data = $body['data'];

        // 檢查回傳的股票代碼與名稱
        $this->assertEquals($stockCode, $data['stockCode']);
        $this->assertNotEmpty($data['stockName']);
        $this->assertGreaterThanOrEqual(2, count($data['items']), '應該有兩個以上的歷年紀念品資料');

        foreach ($data['items'] as $item) {
            $this->assertArrayHasKey('meetingDate', $item);
            $this->assertArrayHasKey('meetingType', $item);
            $this->assertArrayHasKey('giftName', $item);
            $this->assertArrayHasKey('giftImg', $item);
            $this->assertIsArray($item['documentCombinations']);
        }
    }
}
