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

        // 取得身分證字號
        $idCardNums = $this->orderModel->getIdCardNumsBySGId($sgId);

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
