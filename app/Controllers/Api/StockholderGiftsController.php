<?php

namespace App\Controllers\Api;

use App\Entities\StockholderGift;
use App\Libraries\JWTService;
use App\Libraries\StockholderGiftService;
use App\Models\DocumentModel;
use App\Models\StockholderGiftsModel;
use Exception;
use App\Libraries\VoteStorageService;

// 股東會資訊
class StockholderGiftsController extends BaseApiController
{
    protected $sgModel;
    protected $docModel;
    private $sgSer;
    private $voteStorageService;
    private $jwtService;

    public function __construct()
    {
        $this->sgModel = new StockholderGiftsModel();
        $this->docModel = new DocumentModel();
        $this->sgSer = new StockholderGiftService();
        $this->voteStorageService = new VoteStorageService();
        $this->jwtService = new JWTService();
    }

    // 列表-前台
    public function index()
    {
        try {
            $params = $this->request->getGet();
            $datas = $this->sgSer->getList($params, 'frontend');

            return $this->successResponse('', $datas);
        } catch (\Exception $e) {
            return $this->errorResponse('取得列表時發生錯誤', $e);
        }
    }

    // 列表-後台
    public function index_backend()
    {
        try {
            $params = $this->request->getGet();
            $datas = $this->sgSer->getList($params, 'backend');

            return $this->successResponse('', $datas);
        } catch (\Exception $e) {
            return $this->errorResponse('取得列表時發生錯誤', $e);
        }
    }

    // 選項
    public function getOptions()
    {
        try {
            $options = $this->sgModel->getOptions();

            $options['documents'] = $this->sgSer->getDocumentOptions();

            return $this->successResponse('', $options);
        } catch (\Exception $e) {
            return $this->errorResponse('取得選項時發生錯誤', $e);
        }
    }

    // 新增
    public function create()
    {
        try {
            $this->sgModel->transStart();

            $data = $this->request->getJSON(true);
            $stock = new StockholderGift();
            $stock->fill($data);

            if ($this->sgModel->checkDuplicateStockCode($stock->stockCode, $stock->meetingDate)) {
                return $this->errorResponse('重複的股號');
            }

            $sgId = $this->sgModel->insert($stock);

            if (!$sgId) {
                throw new \Exception('新增股東會資訊失敗');
            }

            // 處理文件組合
            if (!empty($data['combinations']) && is_array($data['combinations'])) {
                $this->docModel->createCombinations($sgId, $data['combinations']);
            }

            $this->sgModel->transComplete();

            return $this->successResponse('新增成功');
        } catch (\Exception $e) {
            $this->sgModel->transRollback();

            return $this->errorResponse('新增時發生錯誤', $e);
        }
    }

    // 詳細
    public function detail($id)
    {
        try {
            $result = $this->sgSer->getDetail((int)$id);

            return $this->successResponse('', $result);
        } catch (\Exception $e) {
            return $this->errorResponse('取得詳細時發生錯誤', $e);
        }
    }

    // 修改
    public function edit($id = null)
    {
        try {
            // 獲取主要數據
            $requestData = $this->request->getJSON(true);

            // 檢查是否包含文件組合數據
            $combinations = $requestData['combinations'] ?? null;

            // 移除不屬於 StockholderGift 模型的數據
            if (isset($requestData['combinations'])) {
                unset($requestData['combinations']);
            }

            // 調用服務層方法進行更新
            $this->sgSer->updateStockholderGift($id, $requestData, $combinations);

            return $this->successResponse('修改成功');
        } catch (\Exception $e) {
            return $this->errorResponse('修改時發生錯誤', $e);
        }
    }

    // 刪除
    public function delete($id = null)
    {
        try {
            $data = $this->sgModel->find($id);

            if (!$data) {
                return $this->errorResponse('刪除失敗,找不到對象');
            }
            $this->sgModel->delete($id);
            return $this->successResponse('刪除成功');
        } catch (\Exception $e) {
            return $this->errorResponse('刪除時發生錯誤', $e);
        }
    }

    // 歷年發放
    public function getHistoricalGifts()
    {
        try {
            $stockCode = $this->request->getGet('stockCode');
            $datas = $this->sgModel->getHistoricalGifts($stockCode);
            $allIds = array_column($datas, 'sg_Id');
            $allCombinations = $this->docModel->getDocCombinsBySGIds($allIds);
            $items = array_map(function ($item) use ($allCombinations) {
                return [
                    'meetingDate' => $item['sg_MeetingDate'],
                    'meetingType' => StockholderGift::CODE_TABLES['meetingType'][$item['sg_MeetingType']],
                    'giftName' => $item['p_Name'] ?? null,
                    'giftImg' => !empty($item['p_Image']) ? base_url('uploads/gifts/' . $item['p_Image']) : null,
                    'documentCombinations' => $allCombinations[$item['sg_Id']] ?? []
                ];
            }, $datas);

            $result = [
                'stockCode' => $stockCode,
                'stockName' => $datas[0]['sg_StockName'] ?? '',
                'items' => $items
            ];

            return $this->successResponse('', $result);
        } catch (\Exception $e) {
            return $this->errorResponse('取得歷年發放發生錯誤', $e);
        }
    }

    // 取得股票選單
    public function getSGOptions()
    {
        try {
            $result = $this->sgSer->getSGOptions();

            return $this->successResponse('', $result);
        } catch (\Exception $e) {
            return $this->errorResponse('取得初始資料時發生錯誤', $e);
        }
    }

    // 自動抓取股東會資訊
    public function autoGetStockholders()
    {
        try {
            $rssItems = $this->sgSer->crawlerStockholderInfos();

            return $this->successResponse('', $rssItems);
        } catch (Exception $e) {
            return $this->errorResponse('取得股東會資訊 失敗', $e);
        }
    }

    // 更新股東會資訊
    public function updateInfo()
    {
        try {
            $data = $this->request->getJSON();
            $this->sgSer->updateInfo($data);

            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('更新股東會資訊 錯誤', $e);
        }
    }

    // 匯出投票電投單為 Word 檔案
    public function exportVotes($sgId)
    {
        try {
            $token = $this->request->getGet('token');
            $user = $this->jwtService->validateToken($token);

            if ($user->role != 1) {
                return $this->errorResponse('無權限操作');
            }

            $filePaths = $this->voteStorageService->exportVotes($sgId);

            return view('PrintEotes', ['filePaths' => $filePaths]);
        } catch (\Exception $e) {
            return $this->errorResponse('匯出投票電投單失敗', $e);
        }
    }

    // 匯入股東會資料
    public function importStockholders()
    {
        try {
            // 執行匯入腳本
            $scriptPath = APPPATH . 'Libraries/egoodlink_csv2insert.php';

            // 使用 PHP 的輸出緩衝來捕獲腳本輸出
            ob_start();
            include $scriptPath;
            $output = ob_get_clean();

            // 檢查是否有錯誤訊息
            if (strpos($output, '錯誤') !== false) {
                throw new Exception($output);
            }

            return $this->successResponse('匯入完成');
        } catch (Exception $e) {
            return $this->errorResponse('匯入股東會資料錯誤: ' . $e->getMessage());
        }
    }

    // 刪舊圖
    public function deleteOldImages($sgId)
    {
        try {
            $this->voteStorageService->deleteVoteImgBySGId((int)$sgId);
            return $this->successResponse();
        } catch (Exception $e) {
            return $this->errorResponse('刪除舊圖錯誤', $e);
        }
    }

    public function show($filename = "")
    {
        $tmpstr = explode("_", $filename);
        $tmpstr2 = explode(".", $tmpstr[1]);
        $path = WRITEPATH . 'uploads/votes/' . $tmpstr2[0] . "/" . $filename;
        log_message('debug',$path);
        if (!file_exists($path)) {
            return $this->response->setStatusCode(404);
        }

        return $this->response
            ->setContentType('image/jpeg') // 根據圖片類型調整
            ->setBody(file_get_contents($path));
    }
}
