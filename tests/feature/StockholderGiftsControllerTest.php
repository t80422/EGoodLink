<?php

namespace Tests\Feature;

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

    protected $seed = [
        UserSeeder::class,
        StockholderGiftsSeeder::class,
        DocumentsSeeder::class,
        DocumentCombinationsSeeder::class,
        ProductsSeeder::class,
    ];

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
}