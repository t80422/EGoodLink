<?php

namespace Tests\Unit;

use App\Models\ShipmentModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

class ShipmentModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $shipmentModel;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->shipmentModel = new ShipmentModel();
        
        // 清空資料表
        $this->db->table('shipments')->truncate();
    }

    public function testGenerateShipmentNumWithNoExistingShipments()
    {
        // 當沒有任何出貨單時
        $shipmentNum = $this->shipmentModel->generateShipmentNum();
        
        $today = date('Ymd');
        $expected = $today . '001';
        
        $this->assertEquals($expected, $shipmentNum, '當沒有出貨單時應該從001開始');
    }

    public function testGenerateShipmentNumWithExistingShipments()
    {
        // 先新增一筆測試資料
        $today = date('Ymd');
        $this->shipmentModel->insert([
            's_Number' => $today . '001',
            's_Date' => date('Y-m-d'),
        ]);

        // 產生新的出貨單號
        $shipmentNum = $this->shipmentModel->generateShipmentNum();
        $expected = $today . '002';
        
        $this->assertEquals($expected, $shipmentNum, '應該產生序號002');
    }
}
