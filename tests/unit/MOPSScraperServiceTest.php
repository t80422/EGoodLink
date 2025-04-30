<?php

namespace Tests\Unit;

use App\Entities\StockholderGift;
use App\Libraries\MOPSScraperService;
use PHPUnit\Framework\TestCase;

class MOPSScraperServiceTest extends TestCase
{
    public function testFetchStockholderMeetingDetail()
    {
        $service = new MOPSScraperService();

        // 測試臨時股東會的 HTML 內容
        $htmlContentTemporary = '<td align="left">二、股東會種類：股東臨時會</td>';
        $resultTemporary = $service->fetchStockholderMeetingDetail($htmlContentTemporary);
        $this->assertEquals(StockholderGift::MEETING_TYPE_TEMPORARY, $resultTemporary['meetingType']);

        // 測試常會的 HTML 內容
        $htmlContentRegular = '<td align="left">二、股東會種類：股東常會</td>';
        $resultRegular = $service->fetchStockholderMeetingDetail($htmlContentRegular);
        $this->assertEquals(StockholderGift::MEETING_TYPE_REGULAR, $resultRegular['meetingType']);
    }
}
