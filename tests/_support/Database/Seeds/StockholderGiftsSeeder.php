<?php

namespace Tests\Support\Database\Seeds;

use App\Entities\StockholderGift;
use CodeIgniter\Database\Seeder;

class StockholderGiftsSeeder extends Seeder
{
    public function run()
    {
        $today = date('Y-m-d');
        $data = [
            [
                'sg_StockCode'  => 'STK001',
                'sg_StockName'  => '股票1',
                'sg_MeetingDate'=> $today,
                'sg_GiftStatus' => StockholderGift::GIFT_STATUS_GIFT,
                'sg_MeetingType' => StockholderGift::MEETING_TYPE_REGULAR,
            ],
            [
                'sg_StockCode'  => 'STK001',
                'sg_StockName'  => '股票1',
                'sg_MeetingDate'=> '2024-01-02',
                'sg_GiftStatus' => StockholderGift::GIFT_STATUS_GIFT,
                'sg_MeetingType' => StockholderGift::MEETING_TYPE_REGULAR,
            ],
            [
                'sg_StockCode'  => 'STK003',
                'sg_StockName'  => '股票3',
                'sg_MeetingDate'=> '2000-01-01',
                'sg_GiftStatus' => StockholderGift::GIFT_STATUS_GIFT,
                'sg_MeetingType' => StockholderGift::MEETING_TYPE_TEMPORARY,
            ],
        ];
        $this->db->table('stockholder_gifts')->insertBatch($data);
    }
} 