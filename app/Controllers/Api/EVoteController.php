<?php

namespace App\Controllers\Api;

use App\Libraries\EVoteService;
use App\Libraries\UploadService;
use Exception;

// E股投
class EVoteController extends BaseApiController
{
    private $evoteSer;
    private $uploadSer;

    private const UPLOAD_DIR = 'votes';

    public function __construct()
    {
        $this->evoteSer = new EVoteService();
        $this->uploadSer = new UploadService();
    }

    // 取得尚未投票的列表
    public function getUserPendingVotes($userId = null)
    {
        try {
            // 獲取當前登入的使用者
            $currentUser = \Config\Services::auth()->getUser();
            $currentUserId = $currentUser ? $currentUser->getId() : null;

            // 檢查傳入的 userId 是否與當前使用者 ID 一致
            if (!$userId || $userId != $currentUserId) {
                return $this->errorResponse('用戶ID不一致或未提供用戶ID');
            }

            $result = $this->evoteSer->getUserPendingVotes($userId);

            return $this->successResponse('', $result);
        } catch (Exception $e) {
            return $this->errorResponse('獲取用戶未投票列表時發生錯誤', $e);
        }
    }

    // 投票圖片上傳
    public function uploadVoteImg()
    {
        try {
            // 檢查是否有上傳圖片
            $img = $this->request->getFile('img');

            if (!$img || !$img->isValid()) {
                return $this->errorResponse('請選擇要上傳的圖片');
            }

            $fileName = $img->getName();
            $parts = explode('_', $fileName);
            
            if (isset($parts[1])) {
                $stockCode = pathinfo($parts[1], PATHINFO_FILENAME);
            } else {
                $stockCode = 'default';
            }

            $dir = self::UPLOAD_DIR . '/' . $stockCode;
            $this->uploadSer->uploadFileForWritable($img,$dir,$img->getName());

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('投票圖片上傳錯誤', $e);
        }
    }    
    
    // 修改檔名(臨時)
    public function renameVoteImg()
    {
        try {
            // 1. 取得目錄下所有檔案
            $sourceDir = WRITEPATH . 'uploads/votes';
            $fileList = [];
            
            // 確保目錄存在
            if (!is_dir($sourceDir)) {
                return $this->errorResponse('投票圖片目錄不存在');
            }
            
            // 取得目錄中的所有檔案
            if ($handle = opendir($sourceDir)) {
                while (false !== ($entry = readdir($handle))) {
                    $filePath = $sourceDir . '/' . $entry;
                    // 排除.和..目錄以及子目錄
                    if ($entry != '.' && $entry != '..' && is_file($filePath)) {
                        $fileList[] = $entry;
                    }
                }
                closedir($handle);
            }
            
            if (empty($fileList)) {
                return $this->successResponse('沒有找到需要重命名的檔案');
            }
            
            $renameCount = 0;
            $errorFiles = [];

            // 2. 處理每個檔案
            foreach ($fileList as $filename) {
                try {
                    // 解析檔案名稱 sgId_saId 格式
                    $parts = explode('_', $filename);
                    if (count($parts) < 2) {
                        $errorFiles[] = ['file' => $filename, 'reason' => '檔名格式不符合 sgId_saId'];
                        continue;
                    }
                    
                    $sgId = $parts[0];
                    $saId = pathinfo($parts[1], PATHINFO_FILENAME); // 移除可能的副檔名
                    $extension = pathinfo($filename, PATHINFO_EXTENSION);
                    
                    // 查詢 SubAccount 取得身份證號
                    $subAccount = $this->evoteSer->getSubAccount($saId);
                    if (!$subAccount || empty($subAccount->idCardNum)) {
                        $errorFiles[] = ['file' => $filename, 'reason' => '找不到對應的子帳號或身份證號'];
                        continue;
                    }
                    
                    // 查詢 StockholderGift 取得股票代碼
                    $stockholderGift = $this->evoteSer->getStockholderGift($sgId);
                    if (!$stockholderGift || empty($stockholderGift->stockCode)) {
                        $errorFiles[] = ['file' => $filename, 'reason' => '找不到對應的股東會或股票代碼'];
                        continue;
                    }
                    
                    // 3. 建立資料夾結構
                    $targetDir = $sourceDir . '/' . $stockholderGift->stockCode;
                    if (!is_dir($targetDir)) {
                        if (!mkdir($targetDir, 0755, true)) {
                            $errorFiles[] = ['file' => $filename, 'reason' => '無法建立目標資料夾'];
                            continue;
                        }
                    }
                    
                    // 4. 重命名檔案並移動
                    $newFilename = $subAccount->idCardNum . '_' . $stockholderGift->stockCode . '.' . $extension;
                    $sourcePath = $sourceDir . '/' . $filename;
                    $targetPath = $targetDir . '/' . $newFilename;
                    
                    if (@rename($sourcePath, $targetPath)) {
                        $renameCount++;
                    } else {
                        $errorFiles[] = ['file' => $filename, 'reason' => '檔案重命名失敗'];
                    }
                } catch (Exception $e) {
                    $errorFiles[] = ['file' => $filename, 'reason' => $e->getMessage()];
                }
            }
            
            $result = [
                'success' => $renameCount,
                'errors' => count($errorFiles),
                'errorFiles' => $errorFiles
            ];
            
            return $this->successResponse('處理完成', $result);
        } catch (Exception $e) {
            return $this->errorResponse('重命名檔案時發生錯誤', $e);
        }
    }
        }
