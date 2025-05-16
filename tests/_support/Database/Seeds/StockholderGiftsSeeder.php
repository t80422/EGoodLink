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
                'sg_LOA'        => true, // 設定為true表示有委託授權書
                'sg_VotingDateStart' => $today,
                'sg_VotingDateEnd'   => date('Y-m-d', strtotime('+1 day')),
                'sg_DeadlineDate' => date('Y-m-d', strtotime('+2 day')),
            ],
            [
                'sg_StockCode'  => 'STK002',
                'sg_StockName'  => '股票2',
                'sg_MeetingDate'=> '2024-01-02',
                'sg_GiftStatus' => StockholderGift::GIFT_STATUS_GIFT,
                'sg_MeetingType' => StockholderGift::MEETING_TYPE_REGULAR,
                'sg_LOA'        => false, // 設定為false表示沒有委託授權書
                'sg_VotingDateStart' => '2024-01-01',
                'sg_VotingDateEnd'   => '2024-01-03',
                'sg_DeadlineDate' => '2024-01-04',
            ],
            [
                'sg_StockCode'  => 'STK003',
                'sg_StockName'  => '股票3',
                'sg_MeetingDate'=> '2000-01-01',
                'sg_GiftStatus' => StockholderGift::GIFT_STATUS_GIFT,
                'sg_MeetingType' => StockholderGift::MEETING_TYPE_TEMPORARY,
                'sg_LOA'        => true,
                'sg_VotingDateStart' => '2000-01-01',
                'sg_VotingDateEnd'   => '2000-01-02',
                'sg_DeadlineDate' => '2000-01-03',
            ],
            [
                'sg_StockCode'  => 'STK004',
                'sg_StockName'  => '股票4',
                'sg_MeetingDate'=> $today,
                'sg_GiftStatus' => StockholderGift::GIFT_STATUS_GIFT,
                'sg_MeetingType' => StockholderGift::MEETING_TYPE_REGULAR,
                'sg_LOA'        => true, // 另一個帶有LOA授權的股東會
                'sg_VotingDateStart' => $today,
                'sg_VotingDateEnd'   => date('Y-m-d', strtotime('+1 day')),
                'sg_DeadlineDate' => date('Y-m-d', strtotime('+2 day')),
            ],
            [
                'sg_StockCode'  => 'STK005',
                'sg_StockName'  => '股票5',
                'sg_MeetingDate'=> $today,
                'sg_GiftStatus' => StockholderGift::GIFT_STATUS_NONE,
                'sg_MeetingType' => StockholderGift::MEETING_TYPE_REGULAR,
                'sg_LOA'        => false, // 沒有LOA授權的股東會
                'sg_VotingDateStart' => $today,
                'sg_VotingDateEnd'   => date('Y-m-d', strtotime('+1 day')),
                'sg_DeadlineDate' => date('Y-m-d', strtotime('+2 day')),
            ],
            [
                'sg_StockCode'  => 'STK006',
                'sg_StockName'  => '股票6',
                'sg_MeetingDate'=> date('Y-m-d', strtotime('-4 day')),
                'sg_GiftStatus' => StockholderGift::GIFT_STATUS_GIFT,
                'sg_MeetingType' => StockholderGift::MEETING_TYPE_REGULAR,
                'sg_LOA'        => true, // 另一個帶有LOA授權的股東會
                'sg_VotingDateStart' => date('Y-m-d', strtotime('-3 day')),
                'sg_VotingDateEnd'   => date('Y-m-d', strtotime('-2 day')),
                'sg_DeadlineDate' => date('Y-m-d', strtotime('-1 day')),
            ],
            [
                'sg_StockCode'  => 'STK007',
                'sg_StockName'  => '股票7',
                'sg_MeetingDate'=> $today,
                'sg_GiftStatus' => StockholderGift::GIFT_STATUS_GIFT,
                'sg_MeetingType' => StockholderGift::MEETING_TYPE_REGULAR,
                'sg_LOA'        => false, // 沒有LOA授權的股東會
                'sg_VotingDateStart' => date('Y-m-d', strtotime('+1 day')),
                'sg_VotingDateEnd'   => date('Y-m-d', strtotime('+2 day')),
                'sg_DeadlineDate' => date('Y-m-d', strtotime('+3 day')),
            ],

        ];
        $this->db->table('stockholder_gifts')->insertBatch($data);
    }
}