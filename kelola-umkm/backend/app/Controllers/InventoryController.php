<?php

namespace App\Controllers;

use App\Models\PurchaseOrderModel;
use App\Models\PurchaseOrderItemModel;
use App\Models\StockOpnameModel;
use App\Models\StockOpnameItemModel;
use App\Models\FinanceModel;
use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\ResponseTrait;

class InventoryController extends ResourceController
{
    use ResponseTrait;

    protected $poModel;
    protected $poItemModel;
    protected $opnameModel;
    protected $opnameItemModel;
    protected $financeModel;

    public function __construct()
    {
        $this->poModel         = new PurchaseOrderModel();
        $this->poItemModel     = new PurchaseOrderItemModel();
        $this->opnameModel     = new StockOpnameModel();
        $this->opnameItemModel = new StockOpnameItemModel();
        $this->financeModel    = new FinanceModel();
    }

    // =========================================================
    // PURCHASE ORDER
    // =========================================================

    /**
     * GET /api/inventory/purchase-orders
     * Daftar purchase order
     */
    public function purchaseOrders()
    {
        $status = $this->request->getGet('status');
        $page   = (int) ($this->request->getGet('page') ?? 1);

        $builder = $this->poModel;

        if ($status) {
            $builder = $builder->where('status', $status);
        }

        $orders = $builder->orderBy('created_at', 'DESC')
                          ->paginate(20, 'default', $page);

        return $this->respond([
            'status'  => true,
            'message' => 'Daftar purchase order',
            'data'    => $orders,
        ]);
    }

    /**
     * GET /api/inventory/purchase-orders/:id
     * Detail purchase order
     */
    public function purchaseOrderDetail($id = null)
    {
        $po = $this->poModel->getPurchaseOrderWithItems((int) $id);

        if (!$po) {
            return $this->failNotFound('Purchase order tidak ditemukan');
        }

        return $this->respond([
            'status'  => true,
            'message' => 'Detail purchase order',
            'data'    => $po,
        ]);
    }

    /**
     * POST /api/inventory/purchase-orders
     * Buat purchase order baru
     */
    public function createPurchaseOrder()
    {
        $rules = [
            'supplier_id' => 'required|integer',
            'items'       => 'required',
        ];

        if (!$this->validate($rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $data  = $this->request->getJSON(true);
        $items = $data['items'] ?? [];

        if (empty($items)) {
            return $this->fail('Items tidak boleh kosong');
        }

        // Hitung total
        $totalAmount = 0;
        foreach ($items as $item) {
            $subtotal     = $item['quantity'] * $item['unit_price'];
            $totalAmount += $subtotal;
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $poNumber = $this->poModel->generatePoNumber();

        $poData = [
            'po_number'    => $poNumber,
            'supplier_id'  => $data['supplier_id'],
            'user_id'      => $data['user_id'] ?? 1,
            'total_amount' => $totalAmount,
            'status'       => 'draft',
            'notes'        => $data['notes'] ?? null,
            'order_date'   => $data['order_date'] ?? date('Y-m-d'),
        ];

        $this->poModel->insert($poData);
        $poId = $this->poModel->getInsertID();

        foreach ($items as $item) {
            $subtotal = $item['quantity'] * $item['unit_price'];

            $this->poItemModel->insert([
                'purchase_order_id' => $poId,
                'product_id'        => $item['product_id'],
                'product_name'      => $item['product_name'],
                'quantity'          => $item['quantity'],
                'unit_price'        => $item['unit_price'],
                'subtotal'          => $subtotal,
                'received_quantity' => 0,
            ]);
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return $this->fail('Gagal membuat purchase order');
        }

        $po = $this->poModel->getPurchaseOrderWithItems($poId);

        return $this->respondCreated([
            'status'  => true,
            'message' => 'Purchase order berhasil dibuat',
            'data'    => $po,
        ]);
    }

    /**
     * PUT /api/inventory/purchase-orders/:id/receive
     * Terima barang dari purchase order
     */
    public function receivePurchaseOrder($id = null)
    {
        $po = $this->poModel->find($id);

        if (!$po) {
            return $this->failNotFound('Purchase order tidak ditemukan');
        }

        if (!in_array($po['status'], ['draft', 'ordered', 'partial'])) {
            return $this->fail('Purchase order tidak bisa diterima dengan status: ' . $po['status']);
        }

        $data          = $this->request->getJSON(true);
        $receivedItems = $data['items'] ?? [];

        $db = \Config\Database::connect();
        $db->transStart();

        $allReceived = true;

        foreach ($receivedItems as $item) {
            // Update received quantity
            $this->poItemModel->update($item['id'], [
                'received_quantity' => $item['received_quantity'],
            ]);

            // Tambah stok produk
            $poItem = $this->poItemModel->find($item['id']);
            if ($poItem) {
                $addedQty = $item['received_quantity'] - ($poItem['received_quantity'] ?? 0);
                if ($addedQty > 0) {
                    $db->table('products')->where('id', $poItem['product_id'])
                       ->set('stock', 'stock + ' . $addedQty, false)
                       ->update();
                }

                if ($item['received_quantity'] < $poItem['quantity']) {
                    $allReceived = false;
                }
            }
        }

        // Update status PO
        $newStatus = $allReceived ? 'received' : 'partial';
        $updateData = ['status' => $newStatus];

        if ($allReceived) {
            $updateData['received_date'] = date('Y-m-d');
        }

        $this->poModel->update($id, $updateData);

        // Catat ke finance sebagai expense jika fully received
        if ($allReceived) {
            $this->financeModel->recordPurchaseExpense((int) $id, (float) $po['total_amount'], $po['user_id']);
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return $this->fail('Gagal menerima barang');
        }

        return $this->respond([
            'status'  => true,
            'message' => 'Barang berhasil diterima',
            'data'    => $this->poModel->getPurchaseOrderWithItems((int) $id),
        ]);
    }

    /**
     * PUT /api/inventory/purchase-orders/:id/cancel
     * Batalkan purchase order
     */
    public function cancelPurchaseOrder($id = null)
    {
        $po = $this->poModel->find($id);

        if (!$po) {
            return $this->failNotFound('Purchase order tidak ditemukan');
        }

        if ($po['status'] === 'received') {
            return $this->fail('Purchase order yang sudah diterima tidak bisa dibatalkan');
        }

        $this->poModel->update($id, ['status' => 'cancelled']);

        return $this->respond([
            'status'  => true,
            'message' => 'Purchase order berhasil dibatalkan',
        ]);
    }

    // =========================================================
    // STOCK OPNAME
    // =========================================================

    /**
     * GET /api/inventory/stock-opnames
     * Daftar stock opname
     */
    public function stockOpnames()
    {
        $status = $this->request->getGet('status');

        $builder = $this->opnameModel;

        if ($status) {
            $builder = $builder->where('status', $status);
        }

        $opnames = $builder->orderBy('created_at', 'DESC')->findAll();

        return $this->respond([
            'status'  => true,
            'message' => 'Daftar stock opname',
            'data'    => $opnames,
        ]);
    }

    /**
     * GET /api/inventory/stock-opnames/:id
     * Detail stock opname
     */
    public function stockOpnameDetail($id = null)
    {
        $opname = $this->opnameModel->getOpnameWithItems((int) $id);

        if (!$opname) {
            return $this->failNotFound('Stock opname tidak ditemukan');
        }

        return $this->respond([
            'status'  => true,
            'message' => 'Detail stock opname',
            'data'    => $opname,
        ]);
    }

    /**
     * POST /api/inventory/stock-opnames
     * Buat stock opname baru
     */
    public function createStockOpname()
    {
        $data  = $this->request->getJSON(true);
        $items = $data['items'] ?? [];

        if (empty($items)) {
            return $this->fail('Items tidak boleh kosong');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $opnameNumber = $this->opnameModel->generateOpnameNumber();

        $opnameData = [
            'opname_number' => $opnameNumber,
            'user_id'       => $data['user_id'] ?? 1,
            'status'        => 'in_progress',
            'notes'         => $data['notes'] ?? null,
            'opname_date'   => $data['opname_date'] ?? date('Y-m-d'),
        ];

        $this->opnameModel->insert($opnameData);
        $opnameId = $this->opnameModel->getInsertID();

        foreach ($items as $item) {
            $difference = $item['actual_stock'] - $item['system_stock'];

            $this->opnameItemModel->insert([
                'stock_opname_id' => $opnameId,
                'product_id'      => $item['product_id'],
                'product_name'    => $item['product_name'],
                'system_stock'    => $item['system_stock'],
                'actual_stock'    => $item['actual_stock'],
                'difference'      => $difference,
                'notes'           => $item['notes'] ?? null,
            ]);
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return $this->fail('Gagal membuat stock opname');
        }

        $opname = $this->opnameModel->getOpnameWithItems($opnameId);

        return $this->respondCreated([
            'status'  => true,
            'message' => 'Stock opname berhasil dibuat',
            'data'    => $opname,
        ]);
    }

    /**
     * PUT /api/inventory/stock-opnames/:id/complete
     * Selesaikan stock opname dan adjust stok
     */
    public function completeStockOpname($id = null)
    {
        $result = $this->opnameModel->completeOpname((int) $id);

        if (!$result) {
            return $this->fail('Gagal menyelesaikan stock opname. Pastikan statusnya in_progress.');
        }

        return $this->respond([
            'status'  => true,
            'message' => 'Stock opname berhasil diselesaikan dan stok telah diperbarui',
            'data'    => $this->opnameModel->getOpnameWithItems((int) $id),
        ]);
    }

    /**
     * PUT /api/inventory/stock-opnames/:id/cancel
     * Batalkan stock opname
     */
    public function cancelStockOpname($id = null)
    {
        $opname = $this->opnameModel->find($id);

        if (!$opname) {
            return $this->failNotFound('Stock opname tidak ditemukan');
        }

        if ($opname['status'] === 'completed') {
            return $this->fail('Stock opname yang sudah selesai tidak bisa dibatalkan');
        }

        $this->opnameModel->update($id, ['status' => 'cancelled']);

        return $this->respond([
            'status'  => true,
            'message' => 'Stock opname berhasil dibatalkan',
        ]);
    }
}
