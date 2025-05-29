<?php

namespace App\Libraries;

use App\Entities\StockholderGift;
use DateTime;
use Exception;

class MOPSScraperService
{
  /**
   * 獲取股東會詳細資訊
   *
   * @param string $htmlContent 股東會資訊連結
   * @return array 股東會詳細資訊
   */
  public function fetchStockholderMeetingDetail(string $htmlContent): array
  {
    try {
      $meetingType = '';
      $meetingDate = '';
      $lastBuyDate = '';
      $giftInfo = '';
      $giftStatus = null;
      $giftName = '';
      $voteStartDate = '';
      $voteEndDate = '';

      // 提取會議類型
      if (preg_match('/二、股東會種類：(.*?)(?:<|$)/s', $htmlContent, $matches)) {
        if (strpos($matches[1], '臨時') == true) {
          $meetingType = StockholderGift::MEETING_TYPE_TEMPORARY; // 臨時股東會
        } else if (strpos($matches[1], '常會') == true) {
          $meetingType = StockholderGift::MEETING_TYPE_REGULAR; // 股東常會
        }
      }

      // 提取開會日期
      if (preg_match('/（一）開會日期：(.*?)(?:<|$)/s', $htmlContent, $matches)) {
        $rocDate = trim($matches[1]);
        $meetingDate = $this->convertRocDateToGregorian($rocDate)->format('Y-m-d');
      }

      if (preg_match('/（二）停止股票過戶起訖日期：(.*?)(?:<|$)/s', $htmlContent, $matches)) {
        $transferPeriod = trim($matches[1]);

        // 從範圍中提取第一個日期
        if (preg_match('/(\d+)年(\d+)月(\d+)日/', $transferPeriod, $dateMatches)) {
          $rocYear = (int)$dateMatches[1];
          $month = (int)$dateMatches[2];
          $day = (int)$dateMatches[3];

          // 創建日期對象
          $gregorianDate = new DateTime(sprintf('%04d-%02d-%02d', $rocYear + 1911, $month, $day));

          // 計算最後買進日
          $lastBuyDate = (clone $gregorianDate)->modify('-3 days')->format('Y-m-d');
        }      }

      // 提取紀念品資訊
      if (preg_match('/＊本次股東(常會|臨時會)(紀念品為：|未發放紀念品|尚未決定是否發放紀念品).*?(?=<br|<\/|$)/s', $htmlContent, $matches)) {
        $giftInfo = trim($matches[0]);
      }

      // 判斷是否有紀念品並提取紀念品名稱
      if (strpos($giftInfo, '紀念品為：') !== false) {
        $giftStatus = StockholderGift::GIFT_STATUS_GIFT;

        // 提取紀念品名稱
        if (preg_match('/紀念品為：(.*?)(?:<br|<\/|$)/s', $giftInfo, $nameMatches)) {
          $giftName = trim($nameMatches[1]);
        }
      } elseif (strpos($giftInfo, '未發放紀念品') !== false) {
        $giftStatus = StockholderGift::GIFT_STATUS_NONE;
      } else {
        $giftStatus = StockholderGift::GIFT_STATUS_UNDECIDED; // 尚未決定或未知
      }

      // 提取投票日期起迄
      if (preg_match('/行使期間：自民國(.*?)至(.*?)止/', $htmlContent, $matches)) {
        $startRocDate = trim($matches[1]); // 例如：民國114年05月21日
        $endRocDate = trim($matches[2]);   // 例如：民國114年06月17日

        // 轉換民國年為西元年
        $voteStartDate = $this->convertRocDateToGregorian($startRocDate)->format('Y-m-d');
        $voteEndDate = $this->convertRocDateToGregorian($endRocDate)->format('Y-m-d');
      }

      // 代領截止日
      $deadlineDate = '';

      if (!empty($voteEndDate)) {
        $deadlineDateTime = new DateTime($voteEndDate);
        $deadlineDateTime->modify('+1 day');
        $deadlineDate = $deadlineDateTime->format('Y-m-d');
      }

      return [
        'meetingType' => $meetingType,
        'meetingDate' => $meetingDate,
        'lastBuyDate' => $lastBuyDate,
        'giftInfo' => $giftInfo,
        'giftStatus' => $giftStatus,
        'giftName' => $giftName,
        'votingDateStart' => $voteStartDate,
        'votingDateEnd' => $voteEndDate,
        'deadlineDate'=>$deadlineDate
      ];
    } catch (Exception $e) {
      throw $e;
    }
  }

  /**
   * 取得股票代碼、公司名稱、發布時間
   *
   * @return array
   */
  public function ProcessRSSData(): array
  {
    try {
      $url = 'https://mopsov.twse.com.tw/nas/rss/mopsrss201002.xml';
      $xmlContent = $this->fetchContent($url);

      $xmlContent = mb_convert_encoding($xmlContent, "UTF-8", "big5");
      $xmlContent = '<?xml version="1.0" encoding="UTF-8"?>' . preg_replace('/<\?xml[^>]+\?>/', '', $xmlContent);
      $rss = simplexml_load_string($xmlContent);

      return $this->processRSSItems($rss);
    } catch (Exception $e) {
      throw $e;
    }
  }

  private function processRSSItems($rss): array
  {
    $items = [];

    foreach ($rss->channel->item as $item) {
      $title = (string)$item->title;
      $link = trim((string)$item->link);
      $pubDate = (string)$item->pubDate;
      $dateTime = new DateTime($pubDate);
      $formattedDate = $dateTime->format('Y-m-d H:i:s');

      // 匹配括號中的股票代碼，如 "(1219)" 
      if (preg_match('/\((\d+)\)/', $title, $matches)) {
        $stockCode = $matches[1];
      }

      // 匹配股票代碼後的公司名稱，直到遇到 "-" 符號
      if (preg_match('/\(\d+\)(.*?)-/', $title, $matches)) {
        $stockName = trim($matches[1]);
      }

      $items[] = [
        'stockCode' => $stockCode,
        'stockName' => $stockName,
        'dataSource' => $link,
        'pubDate' => $formattedDate,
      ];
    }

    return $items;
  }

  /**
   * 獲取HTML內容
   *
   * @param string $url 要抓取的URL
   */
  public function fetchContent(string $url): string
  {
    $curl = curl_init();

    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($curl, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/58.0.3029.110 Safari/537.3');
    curl_setopt($curl, CURLOPT_TIMEOUT, 50);

    $content = curl_exec($curl);

    usleep(200000); // 等待0.2秒

    if (curl_errno($curl)) {
      throw new Exception('cURL Error: ' . curl_error($curl));
    }

    $httpStatus = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    if ($httpStatus !== 200) {
      throw new Exception('HTTP Error: Status ' . $httpStatus);
    }

    curl_close($curl);

    return $content;
  }

  /**
   * 將民國年日期轉換為西元年日期（yyyy-MM-dd格式）
   *
   * @param string $rocDate 民國年日期（如：114年5月27日）
   * @return ?DateTime
   */
  private function convertRocDateToGregorian(string $rocDate): ?DateTime
  {
    // 使用正則表達式匹配民國年、月、日
    if (preg_match('/(\d+)年(\d+)月(\d+)日/', $rocDate, $matches)) {
      $rocYear = (int)$matches[1];
      $month = (int)$matches[2];
      $day = (int)$matches[3];

      // 民國年轉換為西元年
      $gregorianYear = $rocYear + 1911;

      return new DateTime(sprintf('%04d-%02d-%02d', $gregorianYear, $month, $day));
    }

    return null;
  }
}
