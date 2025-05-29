<?php

namespace App\Models;

use App\Entities\Product;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table = 'products';
    protected $primaryKey = 'p_Id';
    protected $returnType = Product::class;
    protected $allowedFields = [
        'p_sg_Id',
        'p_Name',
        'p_Image',
        'p_InboundQty',
        'p_OutboundQty',
        'p_Sequence',
        'p_CreatedBy',
        'p_UpdatedBy',
        'p_qty'
    ];

    /**
     * 取得紀念品新順序
     *
     * @param integer $sgId
     * @return integer
     */
    public function getNextSequence(int $sgId): int
    {
        $result = $this->where('p_sg_Id', $sgId)
            ->selectMax('p_Sequence')
            ->first();

        return ($result->sequence ?? 0) + 1;
    }

    public function getList(array $params = []): array
    {
        $builder = $this->baseBuilder();
        $this->applySearchFilters($builder, $params);

        $total = $builder->countAllResults(false);
        $page = empty($params['page']) ? 1 : $params['page'];
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $items = $builder->limit($limit, $offset)->get()->getResult($this->returnType);

        return [
            'total' => $total,
            'page' => $page,
            'totalPage' => ceil($total / $limit),
            'items' => $items
        ];
    }

    public function getDetail(int $id): ?Product
    {
        return $this->baseBuilder()
            ->where('p.p_Id', $id)
            ->get()
            ->getResult($this->returnType)[0] ?? null;
    }

    /**
     * 取得紀念品列表
     *
     * @param integer $sgId 股東會Id
     * @return array 紀念品列表
     */
    public function getBySGId(int $sgId): array
    {
        return $this->builder()
            ->where('p_sg_Id', $sgId)
            ->get()
            ->getResult($this->returnType);
    }

    /**
     * 更新出貨數量
     *
     * @param integer $id 紀念品ID
     * @param integer $qty 出貨數量
     * @return boolean
     */
    public function updateOutboundQty(int $id, int $qty)
    {
        $product = $this->find($id);

        if (!$product || $product->getAvailableStock() < $qty) {
            return false;
        }

        return $this->set('p_OutboundQty', "p_OutboundQty + {$qty}", false);
    }

    public function getBySGIdAndName($sgId, $productName)
    {
        $builder = $this->builder()
            ->where('p_sg_Id', $sgId);

        if ($productName) {
            $builder->like('p_Name', $productName);
        }

        return $builder->get()->getResult($this->returnType);
    }

    /**
     * 取得紀念品的庫存數量，以p_sg_Id為key，stock為value
     *
     * @param array $sgIds 股東會Id陣列
     * @return array key => p_sg_Id, value => 庫存數量
     */
    public function getInventoryBySGIds(array $sgIds): array
    {
        $results = $this->builder()
            ->select('p_sg_Id, SUM(p_InboundQty - p_OutboundQty) as stock')
            ->whereIn('p_sg_Id', $sgIds)
            ->groupBy('p_sg_Id')
            ->get()
            ->getResult();

        $inventory = [];
        foreach ($results as $row) {
            $inventory[$row->p_sg_Id] = $row->stock;
        }

        return $inventory;
    }

    /**
     * 取得紀念品的庫存數量，以p_Id為key，stock為value
     *
     * @param array $ids 紀念品Id陣列
     * @return array key => p_Id, value => 庫存數量
     */
    public function getInventoryByIds(array $ids)
    {
        $result = $this->builder()
            ->select('p_Id, p_qty')
            ->whereIn('p_Id', $ids)
            ->get()
            ->getResult();

        $inventory = [];

        foreach ($result as $row) {
            $inventory[$row->p_Id] = $row->p_qty;
        }
        return $inventory;
    }

    private function baseBuilder()
    {
        return $this->builder('products p')
            ->select('
            p.*,
            sg.sg_Id,
            sg.sg_StockCode,
            sg.sg_StockName,
            creator.u_Name as creatorName,
            updater.u_Name as updaterName
        ')
            ->join('stockholder_gifts sg', 'sg.sg_Id = p.p_sg_Id')
            ->join('users as creator', 'creator.u_Id = p.p_CreatedBy', 'left')
            ->join('users as updater', 'updater.u_Id = p.p_UpdatedBy', 'left');
    }

    private function applySearchFilters(BaseBuilder $builder, array $params)
    {
        // 關鍵字
        if (!empty($params['keyword'])) {
            $keyword = $params['keyword'];
            $builder->groupStart()
                ->like('sg_StockName', $keyword)
                ->orLike('sg_StockCode', $keyword)
                ->orLike('p_Name', $keyword)
                ->orLike('creator.u_Name', $keyword)
                ->orLike('updater.u_Name', $keyword)
                ->groupEnd();
        }

        // 建立日期
        if (!empty($params['startDate'])) {
            $builder->where('p_CreatedAt >=', $params['startDate']);
        }

        if (!empty($params['endDate'])) {
            $builder->where('p_CreatedAt <=', $params['endDate']);
        }
    }
}
