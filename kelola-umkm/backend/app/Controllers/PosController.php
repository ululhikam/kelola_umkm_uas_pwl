<?php

namespace App\Controllers;

use App\Models\TransactionModel;
use App\Models\TransactionItemModel;
use App\Models\FinanceModel;
use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\ResponseTrait;

class PosController extends ResourceController
{
    use ResponseTrait;

    protected $transactionModel;
    protected $transactionItemModel;
    protected $financeModel;

    public function __construct()
    {
        $this->transactionModel     = new TransactionModel();
        $this->transactionItemModel = new TransactionItemModel();
        $this->financeModel         = new FinanceModel();
    }

    /**
     * GET /api/pos/transactions
     * Daftar semua transaksi
     */
    public function index()
    {
        $page    = (int) ($this->request->getGet('page') ?? 1);
        $perPage = (int) ($this->request->getGet('per_page') ?? 20);
        $status  = $this->request->getGet('status');
        $search  = $this->request->getGet('search');
        $date    = $this->request->getGet('date');

        $builder = $this->transactionModel;

        if ($status) {
            $builder = $builder->where('status', $status);
        }

        if ($search) {
            $builder = $builder->groupStart()
                               ->like('invoice_number', $search)
                               ->orLike('customer_name', $search)
                               ->groupEnd();
        }

        if ($date) {
            $builder = $builder->where('DATE(created_at)', $date);
        }

        $total        = $builder->countAllResults(false);
        $transactions = $builder->orderBy('created_at', 'DESC')
                                ->paginate($perPage, 'default', $page);

        return $this->respond([
            'status'  => true,
            'message' => 'Daftar transaksi berhasil diambil',
            'data'    => $transactions,
            'pager'   => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'total_pages'  => ceil($total / $perPage),
            ],
        ]);
    }

    /**
     * GET /api/pos/transactions/:id
     * Detail transaksi beserta items
     */
    public function show($id = null)
    {
        $transaction = $this->transactionModel->getTransactionWithItems((int) $id);

        if (!$transaction) {
            return $this->failNotFound('Transaksi tidak ditemukan');
        }

        return $this->respond([
            'status'  => true,
            'message' => 'Detail transaksi',
            'data'    => $transaction,
        ]);
    }

    /**
     * POST /api/pos/checkout
     * Proses checkout / buat transaksi baru
     */
    public function checkout()
    {
        $rules = [
            'items'          => 'required',
            'payment_method' => 'required|in_list[cash,transfer,qris,debit]',
            'payment_amount' => 'required|decimal',
        ];

        if (!$this->validate($rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $items         = $this->request->getJSON(true)['items'] ?? [];
        $customerName  = $this->request->getJSON(true)['customer_name'] ?? null;
        $paymentMethod = $this->request->getJSON(true)['payment_method'];
        $paymentAmount = (float) $this->request->getJSON(true)['payment_amount'];
        $discount      = (float) ($this->request->getJSON(true)['discount'] ?? 0);
        $taxRate       = (float) ($this->request->getJSON(true)['tax_rate'] ?? 0);
        $notes         = $this->request->getJSON(true)['notes'] ?? null;

        if (empty($items)) {
            return $this->fail('Items tidak boleh kosong');
        }

        // Hitung total
        $totalAmount = 0;
        foreach ($items as $item) {
            $itemDiscount = (float) ($item['discount'] ?? 0);
            $subtotal     = ($item['quantity'] * $item['unit_price']) - $itemDiscount;
            $totalAmount += $subtotal;
        }

        $tax        = $totalAmount * ($taxRate / 100);
        $grandTotal = $totalAmount - $discount + $tax;

        // Validasi pembayaran
        if ($paymentAmount < $grandTotal) {
            return $this->fail('Jumlah pembayaran kurang dari total belanja');
        }

        $changeAmount = $paymentAmount - $grandTotal;

        $db = \Config\Database::connect();
        $db->transStart();

        // Simpan transaksi
        $invoiceNumber = $this->transactionModel->generateInvoiceNumber();

        $transactionData = [
            'invoice_number' => $invoiceNumber,
            'user_id'        => $this->request->getJSON(true)['user_id'] ?? 1,
            'customer_name'  => $customerName,
            'total_amount'   => $totalAmount,
            'discount'       => $discount,
            'tax'            => $tax,
            'grand_total'    => $grandTotal,
            'payment_method' => $paymentMethod,
            'payment_amount' => $paymentAmount,
            'change_amount'  => $changeAmount,
            'status'         => 'completed',
            'notes'          => $notes,
        ];

        $this->transactionModel->insert($transactionData);
        $transactionId = $this->transactionModel->getInsertID();

        // Simpan items dan kurangi stok
        foreach ($items as $item) {
            $itemDiscount = (float) ($item['discount'] ?? 0);
            $subtotal     = ($item['quantity'] * $item['unit_price']) - $itemDiscount;

            $this->transactionItemModel->insert([
                'transaction_id' => $transactionId,
                'product_id'     => $item['product_id'],
                'product_name'   => $item['product_name'],
                'quantity'       => $item['quantity'],
                'unit_price'     => $item['unit_price'],
                'discount'       => $itemDiscount,
                'subtotal'       => $subtotal,
            ]);

            // Kurangi stok produk
            $db->table('products')->where('id', $item['product_id'])
               ->set('stock', 'stock - ' . (int) $item['quantity'], false)
               ->update();
        }

        // Catat ke finance sebagai income
        $this->financeModel->recordSaleIncome($transactionId, $grandTotal, $transactionData['user_id']);

        $db->transComplete();

        if (!$db->transStatus()) {
            return $this->fail('Gagal memproses transaksi');
        }

        $transaction = $this->transactionModel->getTransactionWithItems($transactionId);

        return $this->respondCreated([
            'status'  => true,
            'message' => 'Transaksi berhasil',
            'data'    => $transaction,
        ]);
    }

    /**
     * PUT /api/pos/transactions/:id/cancel
     * Batalkan transaksi
     */
    public function cancel($id = null)
    {
        $transaction = $this->transactionModel->find($id);

        if (!$transaction) {
            return $this->failNotFound('Transaksi tidak ditemukan');
        }

        if ($transaction['status'] !== 'completed') {
            return $this->fail('Hanya transaksi berstatus completed yang bisa dibatalkan');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        // Kembalikan stok
        $items = $this->transactionItemModel->where('transaction_id', $id)->findAll();
        foreach ($items as $item) {
            $db->table('products')->where('id', $item['product_id'])
               ->set('stock', 'stock + ' . (int) $item['quantity'], false)
               ->update();
        }

        // Update status transaksi
        $this->transactionModel->update($id, ['status' => 'cancelled']);

        $db->transComplete();

        if (!$db->transStatus()) {
            return $this->fail('Gagal membatalkan transaksi');
        }

        return $this->respond([
            'status'  => true,
            'message' => 'Transaksi berhasil dibatalkan',
        ]);
    }

    /**
     * GET /api/pos/today-summary
     * Ringkasan penjualan hari ini
     */
    public function todaySummary()
    {
        $todayTotal        = $this->transactionModel->getTodaySalesTotal();
        $todayTransactions = $this->transactionModel->getTodayTransactions();
        $topProducts       = $this->transactionItemModel->getTopProducts(5);

        return $this->respond([
            'status'  => true,
            'message' => 'Ringkasan hari ini',
            'data'    => [
                'total_penjualan'    => $todayTotal,
                'jumlah_transaksi'   => count($todayTransactions),
                'produk_terlaris'    => $topProducts,
            ],
        ]);
    }

    /**
     * GET /api/pos/sales-report
     * Laporan penjualan per periode
     */
    public function salesReport()
    {
        $startDate = $this->request->getGet('start_date') ?? date('Y-m-01');
        $endDate   = $this->request->getGet('end_date') ?? date('Y-m-d');

        $report      = $this->transactionModel->getSalesReport($startDate, $endDate);
        $topProducts = $this->transactionItemModel->getTopProducts(10, $startDate, $endDate);

        return $this->respond([
            'status'  => true,
            'message' => 'Laporan penjualan',
            'data'    => [
                'period'          => ['start' => $startDate, 'end' => $endDate],
                'daily_sales'     => $report,
                'top_products'    => $topProducts,
            ],
        ]);
    }
}
