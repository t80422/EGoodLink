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

        // 測試代領截止日是否為投票截止日+1日
        $html='<span style="width:35em;text-align:left;padding-left:0;text-indent:0;">　1.行使期間：自民國114年05月24日至114年06月22日止</span>';
        $result=$service->fetchStockholderMeetingDetail($html);
        
        $this->assertEquals(
            date('Y-m-d', strtotime($result['votingDateEnd'] . ' +1 day')),
            $result['deadlineDate'],
            'Deadline date should be one day after voting end date'
        );
    }
}
