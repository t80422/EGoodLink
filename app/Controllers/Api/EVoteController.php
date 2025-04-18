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

    /**
     * 獲取指定用戶管轄範圍內所有尚未投票但有發放紀念品的股票列表
     * 
     * @param int|null $userId 用戶ID
     */
    public function getUserPendingVotes($userId = null)
    {
        try {
            if (!$userId) {
                return $this->errorResponse('未提供用戶ID');
            }

            $result = $this->evoteSer->getPendingVoteGifts($userId);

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

            $this->uploadSer->uploadFileForWritable($img,self::UPLOAD_DIR,$img->getName());

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('投票圖片上傳錯誤', $e);
        }
    }
}
