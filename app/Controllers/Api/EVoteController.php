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

    // 查看尚未投票的列表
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
}
