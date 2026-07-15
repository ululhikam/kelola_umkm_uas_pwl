<?php

namespace App\Models;

use CodeIgniter\Model;

class PurchaseOrderItemModel extends Model
{
    protected $table            = 'purchase_order_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'purchase_order_id',
        'product_id',
        'product_name',
        'quantity',
        'unit_price',
        'subtotal',
        'received_quantity',
    ];

    protected $validationRules = [
        'purchase_order_id' => 'required|integer',
        'product_id'        => 'required|integer',
        'product_name'      => 'required|string',
        'quantity'          => 'required|integer|greater_than[0]',
        'unit_price'        => 'required|decimal',
    ];

    /**
     * Ambil items berdasarkan purchase_order_id
     */
    public function getItemsByPurchaseOrder(int $poId): array
    {
        return $this->where('purchase_order_id', $poId)->findAll();
    }

    /**
     * Update received quantity
     */
    public function updateReceivedQuantity(int $itemId, int $receivedQty): bool
    {
        return $this->update($itemId, [
            'received_quantity' => $receivedQty,
        ]);
    }
}
