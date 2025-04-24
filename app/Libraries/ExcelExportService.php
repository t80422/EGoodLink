<?php

namespace App\Libraries;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use RuntimeException;

class ExcelExportService
{
    private Spreadsheet $spreadsheet;

    /**
     * Constructor loads the Excel template.
     *
     * @param string $templatePath Full path to the Excel template file
     * @throws RuntimeException if template not found or load fails
     */
    public function __construct(string $templatePath)
    {
        if (! file_exists($templatePath)) {
            throw new RuntimeException("Excel 範本檔不存在：{$templatePath}");
        }

        try {
            $this->spreadsheet = IOFactory::load($templatePath);
        } catch (\Exception $e) {
            throw new RuntimeException('讀取 Excel 範本失敗: ' . $e->getMessage(), 0, $e);
        }
    }

    // /**
    //  * 使用範本匯出出貨單至 Excel 檔案
    //  *
    //  * @param array  $data       由 ShipmentService 提供的匯出資料
    //  * @param string $outputPath 匯出檔案儲存路徑（含檔名.xlsx）
    //  * @throws \RuntimeException 無法寫入檔案時
    //  */
    // public function exportShipment(array $data, string $outputPath): void
    // {
    //     $sheet = $this->spreadsheet->getActiveSheet();

    //     // 單筆資料填值（請根據範本中的實際儲存格位置調整）
    //     $sheet->setCellValue('B2', $data['accountName']);        // 戶名
    //     $sheet->setCellValue('B3', $data['recipientName']);      // 收件人
    //     $sheet->setCellValue('B4', $data['recipientPhone']);     // 電話
    //     $sheet->setCellValue('B5', $data['recipientAddress']);   // 地址
    //     $sheet->setCellValue('B6', $data['memo']);               // 備註
    //     $sheet->setCellValue('B7', $data['totalCount']);         // 總計件數

    //     // 動態明細：假設從第10列開始
    //     $startRow = 10;
    //     $items = $data['items'] ?? [];
    //     $count = count($items);
    //     if ($count > 1) {
    //         $sheet->insertNewRowBefore($startRow + 1, $count - 1);
    //     }
    //     foreach ($items as $idx => $item) {
    //         $row = $startRow + $idx;
    //         $sheet->setCellValue("A{$row}", $item['productName']);
    //         $sheet->setCellValue("B{$row}", $item['qty']);
    //         $sheet->setCellValue("C{$row}", $item['stock']);
    //     }

    //     // 確保目錄存在
    //     $dir = dirname($outputPath);
    //     if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
    //         throw new \RuntimeException("無法建立匯出目錄：{$dir}");
    //     }

    //     // 寫檔
    //     try {
    //         $writer = IOFactory::createWriter($this->spreadsheet, 'Xlsx');
    //         $writer->save($outputPath);
    //     } catch (\Exception $e) {
    //         throw new \RuntimeException('匯出 Excel 檔案失敗：' . $e->getMessage(), 0, $e);
    //     }
    // }

    /**
     * 產生 Excel 檔案二進位內容並回傳，用於直接下載
     *
     * @param array  $data 匯出資料
     * @return string Excel 二進位字串
     * @throws \RuntimeException 寫入緩衝區失敗
     */
    public function exportShipment(array $data): string
    {
        $sheet = $this->spreadsheet->getActiveSheet();

        // 基本欄位
        $sheet->setCellValue('B1', $data['recipientName']);    // 收件人
        $sheet->setCellValue('F1', $data['recipientPhone']);   // 電話
        $sheet->setCellValue('B2', $data['recipientAddress']); // 地址
        $sheet->setCellValue('B3', $data['memo']);             // 備註
        $sheet->setCellValue('F4', $data['totalCount']);       // 總計件數

        // --- 逐件明細 區塊 (第一個動態列表) ---
        $orders       = $data['orders'] ?? [];
        $orderCount   = count($orders);
        $startRowOrd  = 12; // 逐件明細起始列
        if ($orderCount > 1) {
            $sheet->insertNewRowBefore($startRowOrd + 1, $orderCount - 1);
        }

        foreach ($orders as $idx => $order) {
            $row = $startRowOrd + $idx;
            $sheet->setCellValue("A{$row}", $idx + 1);               // 排序
            $sheet->setCellValue("B{$row}", $order['stock']);      // 股票名稱
            $sheet->setCellValue("C{$row}", $order['accountName']); // 戶名
        }

        // --- 紀念品統計 區塊 (第二個動態列表) ---
        $products        = $data['items'] ?? [];
        $productCount    = count($products);
        // 計算第二區塊（紀念品統計）起始列：第一區動態結束後保留2列空間
        $offsetBetween   = 2;
        $startRowProd    = $startRowOrd + $orderCount + $offsetBetween;
        if ($productCount > 1) {
            $sheet->insertNewRowBefore($startRowProd + 1, $productCount - 1);
        }

        // 在插入紀念品統計列之後，複製該列的合併儲存格設定
        $mergeRanges = $sheet->getMergeCells();
        $templMergeProd = [];

        foreach ($mergeRanges as $range) {
            list($start, $end) = explode(':', $range);
            if (
                preg_replace('/\D/', '', $start) == $startRowProd
                && preg_replace('/\D/', '', $end) == $startRowProd
            ) {
                $colStart = preg_replace('/\d/', '', $start);
                $colEnd   = preg_replace('/\d/', '', $end);
                $templMergeProd[] = [$colStart, $colEnd];
            }
        }

        foreach ($products as $idx => $item) {
            $row = $startRowProd + $idx;

            foreach ($templMergeProd as [$colStart, $colEnd]) {
                $sheet->mergeCells("{$colStart}{$row}:{$colEnd}{$row}");
            }

            $sheet->setCellValue("A{$row}", $idx + 1);               // 編號
            $sheet->setCellValue("B{$row}", $item['stock']);        // 股票名稱
            $sheet->setCellValue("C{$row}", $item['productName']);  // 紀念品名稱
            $sheet->setCellValue("G{$row}", $item['qty']);          // 數量
        }

        // 寫入緩衝區並回傳二進位
        try {
            $writer = IOFactory::createWriter($this->spreadsheet, 'Xlsx');
            $temp   = fopen('php://temp', 'r+');
            $writer->save($temp);
            rewind($temp);
            $content = stream_get_contents($temp);
            fclose($temp);

            return $content;
        } catch (\Exception $e) {
            throw new RuntimeException('匯出緩衝區失敗：' . $e->getMessage(), 0, $e);
        }
    }
}
