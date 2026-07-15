<?php

namespace App\Models;

use CodeIgniter\Model;

class StockOpnameModel extends Model
{
    protected $table            = 'stock_opnames';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'opname_number',
        'user_id',
        'status',
        'notes',
        'opname_date',
        'completed_date',
    ];

    protected $validationRules = [
        'opname_number' => 'required|is_unique[stock_opnames.opname_number,id,{id}]',
        'user_id'       => 'required|integer',
        'status'        => 'required|in_list[draft,in_progress,completed,cancelled]',
    ];

    /**
     * Generate nomor opname otomatis
     * Format: SO-YYYYMMDD-XXXX
     */
    public function generateOpnameNumber(): string
    {
        $date   = date('Ymd');
        $prefix = "SO-{$date}-";

        $lastOpname = $this->like('opname_number', $prefix, 'after')
                           ->orderBy('id', 'DESC')
                           ->first();

        if ($lastOpname) {
            $lastNumber = (int) substr($lastOpname['opname_number'], -4);
            $newNumber  = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Ambil opname beserta items
     */
    public function getOpnameWithItems(int $id): ?array
    {
        $opname = $this->find($id);

        if (!$opname) {
            return null;
        }

        $itemModel       = new StockOpnameItemModel();
        $opname['items'] = $itemModel->where('stock_opname_id', $id)->findAll();

        return $opname;
    }

    /**
     * Selesaikan stock opname dan update stok produk
     */
    public function completeOpname(int $id): bool
    {
        $opname = $this->find($id);

        if (!$opname || $opname['status'] !== 'in_progress') {
            return false;
        }

        $itemModel = new StockOpnameItemModel();
        $items     = $itemModel->where('stock_opname_id', $id)->findAll();

        $db = \Config\Database::connect();
        $db->transStart();

        // Update stok produk berdasarkan actual_stock
        foreach ($items as $item) {
            $db->table('products')->where('id', $item['product_id'])->update([
                'stock' => $item['actual_stock'],
            ]);
        }

        // Update status opname
        $this->update($id, [
            'status'         => 'completed',
            'completed_date' => date('Y-m-d'),
        ]);

        $db->transComplete();

        return $db->transStatus();
    }
}
