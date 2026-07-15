<?php

namespace App\Models;

use CodeIgniter\Model;

class PurchaseOrderModel extends Model
{
    protected $table            = 'purchase_orders';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'po_number',
        'supplier_id',
        'user_id',
        'total_amount',
        'status',
        'notes',
        'order_date',
        'received_date',
    ];

    protected $validationRules = [
        'po_number'   => 'required|is_unique[purchase_orders.po_number,id,{id}]',
        'supplier_id' => 'required|integer',
        'user_id'     => 'required|integer',
        'status'      => 'required|in_list[draft,ordered,received,partial,cancelled]',
    ];

    /**
     * Generate nomor PO otomatis
     * Format: PO-YYYYMMDD-XXXX
     */
    public function generatePoNumber(): string
    {
        $date   = date('Ymd');
        $prefix = "PO-{$date}-";

        $lastPo = $this->like('po_number', $prefix, 'after')
                       ->orderBy('id', 'DESC')
                       ->first();

        if ($lastPo) {
            $lastNumber = (int) substr($lastPo['po_number'], -4);
            $newNumber  = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Ambil PO beserta items
     */
    public function getPurchaseOrderWithItems(int $id): ?array
    {
        $po = $this->find($id);

        if (!$po) {
            return null;
        }

        $itemModel   = new PurchaseOrderItemModel();
        $po['items'] = $itemModel->where('purchase_order_id', $id)->findAll();

        return $po;
    }

    /**
     * Ambil PO berdasarkan status
     */
    public function getByStatus(string $status): array
    {
        return $this->where('status', $status)
                    ->orderBy('created_at', 'DESC')
                    ->findAll();
    }

    /**
     * Total pengeluaran pembelian per periode
     */
    public function getPurchaseTotal(string $startDate, string $endDate): float
    {
        $result = $this->selectSum('total_amount')
                       ->where('status', 'received')
                       ->where('DATE(created_at) >=', $startDate)
                       ->where('DATE(created_at) <=', $endDate)
                       ->first();

        return (float) ($result['total_amount'] ?? 0);
    }
}
