<?php

namespace App\Models;

use CodeIgniter\Model;

class StockOpnameItemModel extends Model
{
    protected $table            = 'stock_opname_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'stock_opname_id',
        'product_id',
        'product_name',
        'system_stock',
        'actual_stock',
        'difference',
        'notes',
    ];

    protected $validationRules = [
        'stock_opname_id' => 'required|integer',
        'product_id'      => 'required|integer',
        'product_name'    => 'required|string',
        'system_stock'    => 'required|integer',
        'actual_stock'    => 'required|integer',
    ];

    /**
     * Ambil items berdasarkan stock_opname_id
     */
    public function getItemsByOpname(int $opnameId): array
    {
        return $this->where('stock_opname_id', $opnameId)->findAll();
    }

    /**
     * Hitung total selisih stok pada opname tertentu
     */
    public function getTotalDifference(int $opnameId): int
    {
        $result = $this->selectSum('difference')
                       ->where('stock_opname_id', $opnameId)
                       ->first();

        return (int) ($result['difference'] ?? 0);
    }
}
