<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\Database\Seeds\OrderSeeder;

class OrderControllerTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $seed = OrderSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function testIndexConfirmLOAWithYearSearch()
    {
        $year = date('Y');
        $result = $this->get("/api/order/index_confirmLOA?year={$year}");

        $result->assertOK();
        $response = json_decode($result->getJSON(), true);

        $items = $response['data']['items'];
        foreach ($items as $item) {
            $this->assertStringStartsWith((string)$year, $item['meetingDate']);
        }
    }

    public function testIndexConfirmLOAWithKeywordSearch()
    {
        $params = [
            'stockCode' => '2330',
            'stockName' => '台積電',
            'accountName' => 'John Doe',
            'subAccountName' => 'SubAccount1'
        ];
        $this->withSession(['user_id' => 1]);
        $this->withBodyFormat('json');

        $result = $this->get('api/order/index_confirmLOA?' . http_build_query($params));

        $result->assertStatus(200);
        $response = json_decode($result->getBody(), true);
        $this->assertArrayHasKey('data', $response);
    }
}
