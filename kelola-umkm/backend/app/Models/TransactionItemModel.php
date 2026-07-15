<?php

namespace App\Models;

use CodeIgniter\Model;

class TransactionItemModel extends Model
{
    protected $table            = 'transaction_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'transaction_id',
        'product_id',
        'product_name',
        'quantity',
        'unit_price',
        'discount',
        'subtotal',
    ];

    protected $validationRules = [
        'transaction_id' => 'required|integer',
        'product_id'     => 'required|integer',
        'product_name'   => 'required|string',
        'quantity'       => 'required|integer|greater_than[0]',
        'unit_price'     => 'required|decimal',
    ];

    /**
     * Ambil items berdasarkan transaction_id
     */
    public function getItemsByTransaction(int $transactionId): array
    {
        return $this->where('transaction_id', $transactionId)->findAll();
    }

    /**
     * Hitung produk terlaris
     */
    public function getTopProducts(int $limit = 10, ?string $startDate = null, ?string $endDate = null): array
    {
        $builder = $this->select('product_id, product_name, SUM(quantity) as total_qty, SUM(subtotal) as total_revenue')
                        ->groupBy('product_id, product_name')
                        ->orderBy('total_qty', 'DESC')
                        ->limit($limit);

        if ($startDate && $endDate) {
            $builder->where('DATE(created_at) >=', $startDate)
                    ->where('DATE(created_at) <=', $endDate);
        }

        return $builder->findAll();
    }
}
