<?php

namespace App\Controllers\Api;

use App\Libraries\ShipmentService;
use App\Models\StockholderGiftsModel;
use Config\Services;
use Exception;

class ShipmentController extends BaseApiController
{
    private $shipmentSer;
    private $authSer;
    private $sgModel;

    public function __construct()
    {
        $this->shipmentSer = new ShipmentService();
        $this->authSer = Services::auth();
        $this->sgModel = new StockholderGiftsModel();
    }

    // 新增據點出貨
    public function createLocation()
    {
        try {
            log_message('debug','錯誤測試');    
            $info = [
                'date' => $this->request->getVar('date'),
                'memo' => $this->request->getVar('memo'),
            ];
            $locationId = $this->request->getVar('locationId');
            $productIds = $this->request->getVar('productIds');

            $this->shipmentSer->createByLocation($info, $locationId, $productIds);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('新增時發生錯誤', $e);
        }
    }

    // 新增用戶出貨
    public function createMember()
    {
        try {
            $info = [
                'date' => $this->request->getVar('date'),
                'memo' => $this->request->getVar('memo'),
            ];
            $userId = $this->request->getVar('userId');
            $productIds = $this->request->getVar('productIds');

            log_message('debug',print_r($info, true));
            log_message('debug',print_r($userId, true));
            log_message('debug',print_r($productIds, true));
            $this->shipmentSer->createByMember($info, $userId, $productIds);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('新增時發生錯誤', $e);
        }
    }

    // 列表
    public function index()
    {
        try {
            $params = $this->request->getGet();
            $result = $this->shipmentSer->getList($params);

            return $this->successResponse('', $result);
        } catch (Exception $e) {
            return $this->errorResponse('取得列表時發生錯誤', $e);
        }
    }

    // 取得股東會列表
    public function getStockList()
    {
        try {
            $params = $this->request->getGet();
            $result = $this->sgModel->getStockWithPendingOrders($params);

            return $this->successResponse('', $result);
        } catch (Exception $e) {
            return $this->errorResponse('取得股東會列表時發生錯誤', $e);
        }
    }

    // 詳細
    public function detail($id = null)
    {
        try {
            $data = $this->shipmentSer->getDetail((int)$id);

            return $this->successResponse('', $data);
        } catch (Exception $e) {
            return $this->errorResponse('取得詳細時發生錯誤', $e);
        }
    }

    // 編輯
    public function edit($id = null)
    {
        try {
            $data = $this->request->getJSON(true);
            $this->shipmentSer->updateShipment($id, $data);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('編輯時發生錯誤', $e);
        }
    }

    // 刪除
    public function delete($id = null)
    {
        try {
            $this->shipmentSer->deleteShipment($id);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('刪除時發生錯誤', $e);
        }
    }

    // 取得可出貨會員列表
    public function getShippableUsers()
    {
        try {
            $params = $this->request->getJSON();
            $result = $this->shipmentSer->getShippableUsers($params);

            return $this->successResponse('', $result);
        } catch (Exception $e) {
            return $this->errorResponse('取得可出貨會員列表時發生錯誤', $e);
        }
    }

    // 取得用戶的委託紀念品統計
    public function getOrderSummary($userId = null)
    {
        try {
            $page = $this->request->getVar('page');
            $result = $this->shipmentSer->getOrderSummary($userId, (int)$page);

            return $this->successResponse('', $result);
        } catch (Exception $e) {
            return $this->errorResponse('取得用戶的委託紀念品統計錯誤', $e);
        }
    }

    // 取得我的出貨單列表
    public function getMyShipmentList()
    {
        try {
            $params = $this->request->getGet();
            $userId = $this->authSer->getUser()->id;
            $result = $this->shipmentSer->getMyShipmentList((int)$userId, $params);

            return $this->successResponse('', $result);
        } catch (Exception $e) {
            return $this->errorResponse('取得我的出貨單列表時發生錯誤', $e);
        }
    }

    // 匯出出貨單 Excel 檔案
    public function export($id = null)
    {
        try {
            $shipmentId = (int) $id;
            // 取得匯出所需資料
            $data = $this->shipmentSer->getExportData($shipmentId);

            // 載入 Excel 範本並產生二進位內容
            $templatePath = WRITEPATH . 'templates/出貨單範本檔.xlsx';
            $excelService = new \App\Libraries\ExcelExportService($templatePath);
            $content = $excelService->exportShipment($data);

            // 直接回傳下載，不儲存至本地
            return $this->response->download("出貨單-{$shipmentId}.xlsx", $content, true);
        } catch (Exception $e) {
            return $this->errorResponse('匯出出貨單失敗', $e);
        }
    }

    // 取得據點出貨列表
    public function getShippableLocations()
    {
        try {
            $pIds = $this->request->getVar('pIds');
            $result = $this->shipmentSer->getShippableLocations($pIds);

            return $this->successResponse('', $result);
        } catch (Exception $e) {
            return $this->errorResponse('取得據點出貨列表時發生錯誤', $e);
        }
    }
}
