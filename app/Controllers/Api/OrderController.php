<?php

namespace App\Controllers\Api;

use App\Libraries\OrderService;
use App\Models\OrderModel;
use App\Models\SubAccountModel;
use Config\Services;
use Exception;

// 委託
class OrderController extends BaseApiController
{
    protected $ordModel;
    protected $saModel;
    protected $authSer;
    private $orderSer;

    public function __construct()
    {
        $this->ordModel = new OrderModel();
        $this->saModel = new SubAccountModel();
        $this->authSer = Services::auth();
        $this->orderSer = new OrderService();
    }

    // 建立批次委託
    public function batchCreate()
    {
        try {
            $sgIds = $this->request->getVar('stockIds');

            if (empty($sgIds) || !is_array($sgIds)) {
                return $this->errorResponse('請選擇對象');
            }

            $userId = $this->authSer->getUser()->id;
            $subAccs = $this->saModel->where('sa_u_Id', $userId)->findAll();

            if (empty($subAccs)) {
                return $this->errorResponse('沒有可用的子帳號');
            }

            $subAccIds = array_column($subAccs, 'id');
            $this->ordModel->batchCreate($sgIds, $subAccIds);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('建立批次委託時發生錯誤', $e);
        }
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
}
