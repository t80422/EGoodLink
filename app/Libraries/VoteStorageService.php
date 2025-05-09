<?php

namespace App\Libraries;

use App\Models\OrderModel;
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
    private const CELL_WIDTH = 5500;

    /**
     * 圖片寬度 (px)
     */
    private const IMAGE_WIDTH = 1000;

    /**
     * 圖片高度 (px)
     */
    private const IMAGE_HEIGHT = 175;

    protected $orderModel;

    public function __construct()
    {
        $this->orderModel = new OrderModel();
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
        $entries = $this->orderModel->getSaIdsBySgId($sgId);

        if (empty($entries)) {
            throw new Exception('找不到對應的委託資料');
        }

        // 生成對應的檔名與路徑
        $fileNames = $this->generateFileNamesFromEntries($entries, $sgId);
        $filePaths = $this->getExistingFilePaths($fileNames);

        if (empty($filePaths)) {
            throw new Exception('未找到任何投票圖片');
        }

        // 初始化 PHPWord
        $phpWord = new PhpWord();

        // 建立新分頁並設定窄邊界 (0.5 吋 = 720 twips)
        $section = $phpWord->addSection([
            'marginTop'    => 720,
            'marginBottom' => 720,
            'marginLeft'   => 720,
            'marginRight'  => 720,
        ]);

        // 分組每 8 張圖片，並以 2 欄 x 4 列的表格方式排版
        $chunks = array_chunk($filePaths, 8);

        foreach ($chunks as $index => $chunk) {
            // 第一組不需分頁，其餘組在前一頁後插入分頁
            if ($index > 0) {
                $section->addPageBreak();
            }

            $table = $section->addTable();

            // 每行 2 張圖片
            $rows = array_chunk($chunk, 2);

            foreach ($rows as $row) {
                $table->addRow();

                foreach ($row as $path) {
                    $cell = $table->addCell(self::CELL_WIDTH);

                    // 獲取原始圖片尺寸以確保等比例縮放
                    $imageInfo = getimagesize($path);
                    if ($imageInfo) {
                        $originalWidth = $imageInfo[0];
                        $originalHeight = $imageInfo[1];
                        $aspectRatio = $originalWidth / $originalHeight;

                        // 計算等比例尺寸：以最大寬度為基準
                        $newWidth = self::IMAGE_WIDTH;
                        $newHeight = $newWidth / $aspectRatio;

                        // 如果計算後的高度超過了最大高度，則以高度為基準重新計算
                        if ($newHeight > self::IMAGE_HEIGHT) {
                            $newHeight = self::IMAGE_HEIGHT;
                            $newWidth = $newHeight * $aspectRatio;
                        }

                        $cell->addImage($path, [
                            'width' => $newWidth,
                            'height' => $newHeight,
                            'alignment' => Jc::CENTER
                        ]);
                    } else {
                        // 如果無法獲取圖片資訊，則使用預設尺寸
                        $cell->addImage($path, [
                            'width' => self::IMAGE_WIDTH,
                            'height' => self::IMAGE_HEIGHT,
                            'alignment' => Jc::CENTER
                        ]);
                    }
                }
                // 不足兩張時補空格
                if (count($row) < 2) {
                    $table->addCell(self::CELL_WIDTH);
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
     * 生成檔名：{sgId}_{saId}.jpg
     */
    public function generateFileName(int $sgId, int $saId): string
    {
        return sprintf('%s_%s.jpg', $sgId, $saId);
    }

    /**
     * 批次生成檔名陣列
     * @param array $entries 每筆 entry 包含 saId
     * @param int $sgId 股東會ID
     * @return string[]
     */
    public function generateFileNamesFromEntries(array $entries, int $sgId): array
    {
        return array_map(function ($item) use ($sgId) {
            return $this->generateFileName(
                $sgId,
                $item['saId']
            );
        }, $entries);
    }

    /**
     * 取得存在的檔案路徑列表
     * @param string[] $fileNames
     * @return string[]
     */
    public function getExistingFilePaths(array $fileNames): array
    {
        $paths = [];
        foreach ($fileNames as $name) {
            $file = self::UPLOAD_DIR . $name;
            if (file_exists($file)) {
                $paths[] = $file;
            }
        }
        return $paths;
    }

    /**
     * 檢查投票圖片檔案是否存在
     * @param int $sgId 股東會ID
     * @param int $saId 子帳號ID
     * @return bool
     */
    public function hasVoteImg(int $sgId, int $saId): bool
    {
        $fileName = $this->generateFileName($sgId, $saId);
        $file = self::UPLOAD_DIR . $fileName;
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
    public function storeVoteImg(int $sgId, int $saId, UploadedFile $file): bool
    {
        if ($sgId <= 0 || $saId <= 0) {
            throw new Exception('參數不完整');
        }

        if (!$file->isValid()) {
            throw new Exception('未上傳有效檔案');
        }

        $fileName = $this->generateFileName($sgId, $saId);
        $uploadPath = self::UPLOAD_DIR;

        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0755, true)) {
            throw new Exception('無法建立上傳目錄');
        }

        if (!$file->move($uploadPath, $fileName)) {
            throw new Exception('檔案移動失敗');
        }

        return true;
    }
}
