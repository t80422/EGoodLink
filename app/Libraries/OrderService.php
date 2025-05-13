<?php

namespace App\Libraries;

use App\Entities\Order;
use App\Entities\StockholderGift;
use App\Libraries\DocumentService;
use App\Models\OrderModel;
use App\Models\UserModel;
use App\Models\SubAccountModel;
use App\Models\StockholderGiftsModel;
use Config\Services;

class OrderService
{
    private $userModel;
    private $saModel;
    private $sgModel;
    private $docSer;
    private $voteStorage;
    private $ordModel;
    private $authSer;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->saModel   = new SubAccountModel();
        $this->sgModel   = new StockholderGiftsModel();
        $this->docSer    = new DocumentService();
        $this->voteStorage = new VoteStorageService();
        $this->ordModel  = new OrderModel();
        $this->authSer   = Services::auth();
    }

    public function getConditions(): array
    {
        $options = [];

        // 取得股東會相關選項
        $codeTables = ['meetingType', 'marketType'];

        foreach ($codeTables as $type) {
            $options['moreCondition'][$type] = $this->formatCodeTableOptions(StockholderGift::CODE_TABLES[$type]);
        }

        // 取得訂單狀態選項
        $options['orderStatus'] = $this->formatCodeTableOptions(Order::STATUS_NAMES);

        // 取得繳交項目
        $options['documents'] = $this->docSer->getOptions();

        return $options;
    }

    private function formatCodeTableOptions(array $codeTables): array
    {
        return array_map(function ($code, $name) {
            return [
                'value' => $code,
                'label' => $name
            ];
        }, array_keys($codeTables), array_values($codeTables));
    }

    /**
     * 檢查股東會子帳號投票與文件完成狀態
     *
     * @param array $stockholderGiftIds 股東會 ID 陣列
     * @param int   $userId 登入使用者 ID
     * @return array 回傳 valid 和 invalid 兩種清單，格式 ['valid'=>[], 'invalid'=>[]]
     */
    public function checkStockholderStatus(array $sgIds, int $userId): array
    {

        $userIds     = $this->resolveUserIds($userId);
        $subAccounts = $this->saModel->findByUserIds($userIds);
        $gifts       = $this->sgModel->find($sgIds);

        $valid   = [];
        $invalid = [];

        foreach ($gifts as $sg) {
            foreach ($subAccounts as $sub) {
                // 檢查是否檢查是否超過代領截止日
                if ($sg->sg_Deadline && $sg->sg_Deadline < date('Y-m-d')) {
                    continue;
                }

                // 檢查是否已建立委託
                $order = $this->ordModel->getBySubAccountIdAndStockholderGiftId($sub->sa_Id, $sg->sg_Id);

                // 如果已經有委託，則不需要檢查投票狀態
                if ($order) {
                    continue;
                }

                // 檢查投票狀態
                $hasVoted = $this->voteStorage->hasVoteImg($sg->sg_Id, $sub->sa_Id);

                // 取得所有文件組合的完成狀態
                $docStatuses = $this->docSer->getDocCombinationStatuses($sub->sa_Id, $sg->sg_Id);

                // 判斷是否至少有一組文件組合完全符合
                $docComplete = false;

                foreach ($docStatuses as $statuses) {
                    $allOk = true;

                    foreach ($statuses as $status) {
                        if ($status['docName'] == '不需繳交') {
                            $allOk = true;
                            break;
                        }

                        if (!$status['has']) {
                            $allOk = false;
                            break;
                        }
                    }

                    if ($allOk) {
                        $docComplete = true;
                        break;
                    }
                }

                // 組合回傳資料
                $item = [
                    'sgId'            => $sg->sg_Id,
                    'stockCode'       => $sg->sg_StockCode,
                    'stockName'       => $sg->sg_StockName,
                    'subAccountId'    => $sub->sa_Id,
                    'subAccountName'  => $sub->sa_Name,
                    'hasVoted'        => $hasVoted,
                    'docStatuses'     => $docStatuses,
                ];

                if ($hasVoted && $docComplete) {
                    $valid[] = $item;
                } else {
                    $invalid[] = $item;
                }
            }
        }

        return ['valid' => $valid, 'invalid' => $invalid];
    }

    /**
     * 確認委託
     *
     * @return array
     */
    public function confirmAllOrder()
    {
        // 取得所有股東會id
        $stockholderGifts = $this->sgModel->getOrderable();
        $sgIds = array_map(fn($sg) => $sg->id, $stockholderGifts);

        $userId = $this->authSer->getUser()->id;

        return $this->checkStockholderStatus($sgIds, $userId);
    }

    /**
     * 根據使用者角色取得可用子帳號所屬使用者 IDs
     * 群組帳號會同時回傳自身及底下成員，其他角色只回傳自己
     *
     * @param int $userId 使用者 ID
     * @return int[] 可查詢子帳號的使用者 ID 陣列
     */
    protected function resolveUserIds(int $userId): array
    {
        $user = $this->userModel->find($userId);
        if (!$user) {
            return [];
        }

        if ($user->roleId == UserModel::ROLE_GROUP) {
            $members   = $this->userModel->getMemberIdsByGroupId($userId);
            $memberIds = array_map(fn($u) => $u->u_Id, $members);
            return array_merge([$userId], $memberIds);
        }
        return [$userId];
    }
}
