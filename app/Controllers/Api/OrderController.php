<?php

namespace App\Controllers\Api;

use App\Libraries\OrderService;
use App\Models\OrderModel;
use Config\Services;
use Exception;
use App\Libraries\VoteStorageService;

// 委託
class OrderController extends BaseApiController
{
    private $ordModel;
    private $authSer;
    private $orderSer;
    private $voteStorage;

    public function __construct()
    {
        $this->ordModel = new OrderModel();
        $this->authSer = Services::auth();
        $this->orderSer = new OrderService();
        $this->voteStorage = new VoteStorageService();
    }

    // 列表
    public function index()
    {
        try {
            $params = $this->request->getGet();
            $params['userId'] = $this->authSer->getUser()->id;
            $result = $this->ordModel->getList($params);

            return $this->successResponse('', $result);
        } catch (Exception $e) {
            return $this->errorResponse('取得列表時發生錯誤', $e);
        }
    }

    // 列表-後台
    public function index_admin()
    {
        try {
            $params = $this->request->getGet();
            $result = $this->ordModel->getList_admin($params);

            return $this->successResponse('', $result);
        } catch (Exception $e) {
            return $this->errorResponse('取得列表時發生錯誤', $e);
        }
    }

    // 詳細
    public function detail()
    {
        try {
            $id = $this->request->getGet('id');
            $memo = $this->ordModel->getDetail($id);

            return $this->successResponse('', [
                'id' => $id,
                'memo' => $memo
            ]);
        } catch (Exception $e) {
            $this->errorResponse('取得詳細時發生錯誤', $e);
        }
    }

    // 修改
    public function edit($id = null)
    {
        try {
            $order = $this->ordModel->find($id);

            if (!$order) {
                return $this->errorResponse('找不到指定委託');
            }

            $data = [
                'o_Memo' => $this->request->getVar('memo')
            ];

            $this->ordModel->update($id, $data);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('修改時發生錯誤', $e);
        }
    }

    // 刪除
    public function delete($id = null)
    {
        try {
            $order = $this->ordModel->find($id);

            if (!$order) {
                return $this->errorResponse('找不到指定委託');
            }

            $this->ordModel->delete($id);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('刪除時發生錯誤', $e);
        }
    }

    // 取得更多條件
    public function getConditions()
    {
        try {
            $options = $this->orderSer->getConditions();

            return $this->successResponse('', $options);
        } catch (Exception $e) {
            return $this->errorResponse('取得更多條件錯誤', $e);
        }
    }

    // 確認委託
    public function confirmOrder()
    {
        try {
            $ids = $this->request->getVar('stockholderGiftIds');

            if (empty($ids) || !is_array($ids)) {
                return $this->errorResponse('請提供股東會 ID 陣列');
            }

            $userId = $this->authSer->getUser()->id;
            $data   = $this->orderSer->checkStockholderStatus($ids, $userId);

            return $this->successResponse('', $data);
        } catch (Exception $e) {
            return $this->errorResponse('確認委託時發生錯誤', $e);
        }
    }

    // 確認全部委託
    public function confirmAllOrder()
    {
        try {
            // 設定記憶體限制
            ini_set('memory_limit', '512M');

            $data = $this->orderSer->confirmAllOrder();

            return $this->successResponse('', $data);
        } catch (Exception $e) {
            return $this->errorResponse('確認全部委託時發生錯誤', $e);
        }
    }

    // 送出委託
    public function submitOrder()
    {
        try {
            // 解析 JSON 請求並排除重複後批次新增
            $combos = $this->request->getJSON(true);

            if (empty($combos) || !is_array($combos)) {
                return $this->errorResponse('提交資料不完整');
            }

            $this->ordModel->insertBatchUnique($combos);

            return $this->successResponse('送出委託成功');
        } catch (Exception $e) {
            return $this->errorResponse('送出委託時發生錯誤', $e);
        }
    }

    // 上傳電投圖
    public function uploadVoteImg()
    {
        try {
            $idCardNum  = $this->request->getVar('idCardNum');
            $stockCode  = $this->request->getVar('stockCode');
            $file  = $this->request->getFile('img');
            $this->voteStorage->storeVoteImg($idCardNum, $stockCode, $file);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('上傳失敗', $e);
        }
    }

    // 委託書確認列表
    public function index_confirmLOA()
    {
        try {
            $params = $this->request->getGet();
            $result = $this->ordModel->getLOAOrders($params);

            return $this->successResponse('', $result);
        } catch (Exception $e) {
            return $this->errorResponse('取得列表時發生錯誤', $e);
        }
    }

    // 委託書確認送出
    public function submit()
    {
        try {
            $data = $this->request->getJSON(true);
            $this->ordModel->submitLOAOrders($data);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('送出時發生錯誤', $e);
        }
    }

    // 自行領取
    public function selfPickup()
    {
        try {
            $orderIds = $this->request->getVar('orderIds');

            if (empty($orderIds) || !is_array($orderIds)) {
                return $this->errorResponse('請提供訂單 ID 陣列');
            }

            if (!$this->ordModel->batchSetSelfPickup($orderIds)) {
                return $this->errorResponse('無法更新訂單狀態');
            }

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('自行領取時發生錯誤', $e);
        }
    }

    // 重複領取
    public function repeatPickup()
    {
        try {
            $orderIds = $this->request->getVar('orderIds');

            if (empty($orderIds) || !is_array($orderIds)) {
                return $this->errorResponse('請提供訂單 ID 陣列');
            }

            if (!$this->ordModel->batchSetRepeatPickup($orderIds)) {
                return $this->errorResponse('無法更新訂單狀態');
            }

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('重複領取時發生錯誤', $e);
        }
    }

    // 待出貨
    public function pending()
    {
        try {
            $orderIds = $this->request->getVar('orderIds');

            if (empty($orderIds) || !is_array($orderIds)) {
                return $this->errorResponse('請提供訂單 ID 陣列');
            }

            if (!$this->ordModel->batchSetPending($orderIds)) {
                return $this->errorResponse('無法更新訂單狀態');
            }

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('重複領取時發生錯誤', $e);
        }
    }
}
