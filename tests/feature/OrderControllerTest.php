<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\Database\Seeds\OrderSeeder;
use Tests\Support\Database\Seeds\StockholderGiftsSeeder;
use Tests\Support\Database\Seeds\SubAccountSeeder;
use Tests\Support\Database\Seeds\UserSeeder;
use App\Controllers\Api\OrderController;

class OrderControllerTest extends CIUnitTestCase
{
    use ControllerTestTrait;
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $seed = [
        UserSeeder::class,
        SubAccountSeeder::class,
        OrderSeeder::class,
        StockholderGiftsSeeder::class,
    ];

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function testIndexConfirmLOAWithYearSearch()
    {
        $year = date('Y');

        $result = $this->controller(OrderController::class)
            ->execute('index_confirmLOA', ['year' => $year]);

        $this->assertTrue($result->isOK());
        $response = json_decode($result->getJSON(), true);

        $this->assertArrayHasKey('data', $response);
        if (!empty($response['data']['items'])) {
            foreach ($response['data']['items'] as $item) {
                $this->assertArrayHasKey('stockCode', $item);
                $this->assertArrayHasKey('stockName', $item);
                $this->assertArrayHasKey('accountName', $item);
                $this->assertArrayHasKey('subAccountName', $item);
            }
        }
    }

    // 關鍵字搜尋
    public function testIndexConfirmLOAWithKeywordSearch()
    {
        $result = $this->controller(OrderController::class)
            ->execute('index_confirmLOA', ['keyword' => '2330']);

        $this->assertTrue($result->isOK());
        $response = json_decode($result->getJSON(), true);

        $this->assertArrayHasKey('data', $response);
        if (!empty($response['data']['items'])) {
            foreach ($response['data']['items'] as $item) {
                $this->assertTrue(
                    str_contains($item['stockCode'], '2330') ||
                        str_contains($item['stockName'], '2330') ||
                        str_contains($item['subAccountName'], '2330')
                );
            }
        }
    }
}
