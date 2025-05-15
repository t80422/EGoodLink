<?php

namespace Tests\Support\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ProductsSeeder extends Seeder
{
    public function run()
    {
        // 取得所有股東會資料
        $sgRecords = $this->db->table('stockholder_gifts')
            ->get()
            ->getResultArray();

        $data = [];
        
        foreach ($sgRecords as $index => $sg) {
            $sgId = $sg['sg_Id'];
            
            // 針對不同的股東會設置不同的庫存量
            $inboundQty = 20;  // 預設入庫數量
            $outboundQty = 5;  // 預設出庫數量
            
            // 針對股票B (sg_Id = 2) 設置有限的庫存
            if ($sgId == 2) {
                $inboundQty = 10;
                $outboundQty = 6;
            }
            
            $data[] = [
                'p_sg_Id' => $sgId,
                'p_Name'  => 'Test Gift ' . ($index + 1),
                'p_Image' => 'gift_' . ($index + 1) . '.png',
                'p_InboundQty' => $inboundQty,
                'p_OutboundQty' => $outboundQty
            ];
        }

        if (!empty($data)) {
            $this->db->table('products')->insertBatch($data);
        }
    }
}