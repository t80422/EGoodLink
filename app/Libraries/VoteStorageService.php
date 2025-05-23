<?php

namespace App\Libraries;

use App\Models\OrderModel;
use App\Models\StockholderGiftsModel;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\SimpleType\Jc;
use Exception;
use CodeIgniter\HTTP\Files\UploadedFile;

class VoteStorageService
{
    /**
     * 投票圖片儲存目錄
     */
    private const UPLOAD_DIR = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'votes' . DIRECTORY_SEPARATOR;
    /**
     * 表格單元格寬度 (twips)
     */
    private const CELL_WIDTH = 6600;

    /**
     * 表格單元格高度 (twips)
     */
    private const CELL_HEIGHT = 2850;
    /**
     * 圖片與單元格的邊距比例（1 表示圖片可填滿單元格的 100%）
     */
    private const IMAGE_CELL_RATIO = 1;

    /**
     * twips 到像素的轉換比例 (1 twip = 0.0667 pixels)
     */
    private const TWIPS_TO_PX = 0.0667;

    protected $orderModel;
    private $sgModel;

    public function __construct()
    {
        $this->orderModel = new OrderModel();
        $this->sgModel = new StockholderGiftsModel();
    }

    /**
     * 生成包含投票圖片的 Word 文件並傳輸下載
     *
     * @param int $sgId 股東會ID
     * @throws Exception
     */
    public function exportVotesToWord(int $sgId)
    {
        if ($sgId <= 0) {
            throw new Exception('未提供有效的股東會ID');
        }

        // 從模型取得子帳號ID列表
        $idCardNums = $this->orderModel->getIdCardNumsBySgId($sgId);

        if (empty($idCardNums)) {
            throw new Exception('找不到對應的委託資料');
        }

        // 生成對應的檔名與路徑
        $stock = $this->sgModel->find($sgId);
        $stockCode = $stock->stockCode;
        $fileNames = $this->generateFileNames($idCardNums, $stockCode);
        $filePaths = $this->getExistingFilePaths($stockCode, $fileNames);

        if (empty($filePaths)) {
            throw new Exception('未找到任何投票圖片');
        }

        // 初始化 PHPWord
        $phpWord = new PhpWord(); // 建立新分頁並設定窄邊界 (0.5 厘米 ≈ 284 twips)
        $section = $phpWord->addSection([
            'marginTop'    => 284,
            'marginBottom' => 284,
            'marginLeft'   => 284,
            'marginRight'  => 284,
        ]);

        // 分組每 8 張圖片，並以 2 欄 x 4 列的表格方式排版
        $chunks = array_chunk($filePaths, 8);

        foreach ($chunks as $index => $chunk) {
            // 第一組不需分頁，其餘組在前一頁後插入分頁
            if ($index > 0) {
                $section->addPageBreak();
            }

            // 添加表格並設定表格寬度和居中對齊
            $table = $section->addTable([
                'width' => 100,
                'unit' => 'pct',
                'alignment' => 'center'
            ]);

            // 每行 2 張圖片
            $rows = array_chunk($chunk, 2);
            foreach ($rows as $row) {
                // 添加指定高度的行
                $table->addRow(self::CELL_HEIGHT);

                foreach ($row as $path) {
                    // 設定單元格寬度和垂直置中
                    $cell = $table->addCell(self::CELL_WIDTH, [
                        'valign' => 'center'
                    ]);
                    $imageInfo = getimagesize($path); // 獲取原始圖片尺寸以確保等比例縮放

                    if ($imageInfo) {
                        $originalWidth = $imageInfo[0];
                        $originalHeight = $imageInfo[1];
                        $aspectRatio = $originalWidth / $originalHeight; // 定義單元格的實際工作區域（考慮內邊距）
                        // 將 twips 轉換為像素
                        $cellWidthPx = self::CELL_WIDTH * self::TWIPS_TO_PX;
                        $cellHeightPx = self::CELL_HEIGHT * self::TWIPS_TO_PX;

                        // 保留一些邊距，設置為單元格寬度和高度的比例
                        $maxWidthPx = $cellWidthPx * self::IMAGE_CELL_RATIO;
                        $maxHeightPx = $cellHeightPx * self::IMAGE_CELL_RATIO;

                        // 計算等比例尺寸：以最大寬度為基準
                        $newWidth = $maxWidthPx;
                        $newHeight = $newWidth / $aspectRatio;

                        // 如果計算後的高度超過了最大高度，則以高度為基準重新計算
                        if ($newHeight > $maxHeightPx) {
                            $newHeight = $maxHeightPx;
                            $newWidth = $newHeight * $aspectRatio;
                        }
                        $cell->addImage($path, [
                            'width' => $newWidth,
                            'height' => $newHeight,
                            'alignment' => Jc::CENTER,
                            'top' => -120,    // 設定圖片上方的邊距（單位：像素）
                        ]);
                    } else {
                        // 如果無法獲取圖片資訊，則使用單元格尺寸的 80% 作為預設尺寸
                        $defaultWidth = self::CELL_WIDTH * self::TWIPS_TO_PX * 0.8;
                        $defaultHeight = self::CELL_HEIGHT * self::TWIPS_TO_PX * 0.8;
                        $cell->addImage($path, [
                            'width' => $defaultWidth,
                            'height' => $defaultHeight,
                            'alignment' => Jc::CENTER,
                            'marginTop' => 20,    // 設定圖片上方的邊距（單位：像素）
                        ]);
                    }
                }                // 不足兩張時補空格，並保持相同的高度設定
                if (count($row) < 2) {
                    $table->addCell(self::CELL_WIDTH, [
                        'valign' => 'center'
                    ]);
                }
            }
        }

        // 生成暫存檔並輸出
        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $tempFile = tempnam(sys_get_temp_dir(), 'vote_') . '.docx';
        $writer->save($tempFile);

        // HTTP 標頭與下載
        header('Content-Description: File Transfer');
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="votes_' . $sgId . '.docx"');
        header('Content-Transfer-Encoding: binary');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');

        readfile($tempFile);
        unlink($tempFile);
        exit;
    }

    /**
     * 在網頁上顯示投票圖片
     *
     * @param int $sgId 股東會ID
     * @return array 圖片路徑陣列
     * @throws Exception
     */
    public function exportVotes(int $sgId)
    {
        if ($sgId <= 0) {
            throw new Exception('未提供有效的股東會ID');
        }

        // 從模型取得子帳號ID列表
        $idCardNums = $this->orderModel->getIdCardNumsBySgId($sgId);

        if (empty($idCardNums)) {
            throw new Exception('找不到對應的委託資料');
        }

        // 生成對應的檔名與路徑
        $stock = $this->sgModel->find($sgId);
        $stockCode = $stock->stockCode;
        $fileNames = $this->generateFileNames($idCardNums, $stockCode);
        $filePaths = $this->getExistingFilePaths($stockCode, $fileNames);

        if (empty($filePaths)) {
            throw new Exception('未找到任何投票圖片');
        }

        return $filePaths;
    }

    /**
     * 生成檔名：身分證字號_股號.jpg
     */
    public function generateFileName(string $idCardNum, string $stockCode): string
    {
        return sprintf('%s_%s.jpg', $idCardNum, $stockCode);
    }

    /**
     * 批次生成檔名陣列
     * @param array $idCardNums 身分證字號列表
     * @param string $stockCode 股號
     * @return string[]
     */
    public function generateFileNames(array $idCardNums, string $stockCode): array
    {
        return array_map(function ($item) use ($stockCode) {
            return $this->generateFileName(
                $item['idCardNum'],
                $stockCode
            );
        }, $idCardNums);
    }

    /**
     * 取得存在的檔案路徑列表
     * @param string $stockCode 股號
     * @param string[] $fileNames
     * @return string[]
     */
    public function getExistingFilePaths(string $stockCode, array $fileNames): array
    {
        $paths = [];

        foreach ($fileNames as $name) {
            $file = self::UPLOAD_DIR . $stockCode . DIRECTORY_SEPARATOR . $name;

            if (file_exists($file)) {
                //$paths[] = $stockCode . '/' . $name;
				$paths[] = $name;
            }
        }
        return $paths;
    }

    /**
     * 檢查投票圖片檔案是否存在
     * @param int $idCardNum 身分證字號
     * @param int $stockCode 股號
     * @return bool
     */
    public function hasVoteImg(string $idCardNum, string $stockCode): bool
    {
        $fileName = $this->generateFileName($idCardNum, $stockCode);
        $file = self::UPLOAD_DIR  . $stockCode . DIRECTORY_SEPARATOR . $fileName;
        return file_exists($file);
    }

    /**
     * 儲存上傳的投票圖片
     *
     * @param int $sgId 股東會ID
     * @param int $saId 子帳號ID
     * @param UploadedFile $file 上傳檔案
     * @return bool
     * @throws Exception
     */
    public function storeVoteImg(string $idCardNum, string $stockCode, UploadedFile $file): bool
    {
        if (!$file->isValid()) {
            throw new Exception('未上傳有效檔案');
        }

        $fileName = $this->generateFileName($idCardNum, $stockCode);
        $uploadPath = self::UPLOAD_DIR . $stockCode . DIRECTORY_SEPARATOR;

        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0755, true)) {
            throw new Exception('無法建立上傳目錄');
        }

        if (!$file->move($uploadPath, $fileName)) {
            throw new Exception('檔案移動失敗');
        }

        return true;
    }

    /**
     * 刪除指定股東會的投票圖片
     *
     * @param int $sgId 股東會ID
     * @throws Exception
     */
    public function deleteVoteImgBySGId(int $sgId)
    {
        $stock = $this->sgModel->find($sgId);

        if ($stock) {
            $stockCode = $stock->stockCode;
            $dir = self::UPLOAD_DIR . $stockCode;

            if (is_dir($dir)) {
                array_map('unlink', glob("$dir/*.*"));
                rmdir($dir);
            }
        } else {
            throw new Exception('找不到對應的股東會資料');
        }
    }
}
