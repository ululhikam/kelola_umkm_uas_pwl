<?php

namespace App\Controllers;

use App\Models\FinanceModel;
use App\Models\TransactionModel;
use App\Models\PurchaseOrderModel;
use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\ResponseTrait;

class FinanceController extends ResourceController
{
    use ResponseTrait;

    protected $financeModel;
    protected $transactionModel;
    protected $poModel;

    public function __construct()
    {
        $this->financeModel     = new FinanceModel();
        $this->transactionModel = new TransactionModel();
        $this->poModel          = new PurchaseOrderModel();
    }

    /**
     * GET /api/finance/records
     * Daftar catatan keuangan
     */
    public function index()
    {
        $page      = (int) ($this->request->getGet('page') ?? 1);
        $perPage   = (int) ($this->request->getGet('per_page') ?? 20);
        $type      = $this->request->getGet('type');
        $category  = $this->request->getGet('category');
        $startDate = $this->request->getGet('start_date');
        $endDate   = $this->request->getGet('end_date');

        $builder = $this->financeModel;

        if ($type) {
            $builder = $builder->where('type', $type);
        }

        if ($category) {
            $builder = $builder->where('category', $category);
        }

        if ($startDate) {
            $builder = $builder->where('record_date >=', $startDate);
        }

        if ($endDate) {
            $builder = $builder->where('record_date <=', $endDate);
        }

        $total   = $builder->countAllResults(false);
        $records = $builder->orderBy('record_date', 'DESC')
                           ->orderBy('created_at', 'DESC')
                           ->paginate($perPage, 'default', $page);

        return $this->respond([
            'status'  => true,
            'message' => 'Daftar catatan keuangan',
            'data'    => $records,
            'pager'   => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'total_pages'  => ceil($total / $perPage),
            ],
        ]);
    }

    /**
     * GET /api/finance/records/:id
     * Detail catatan keuangan
     */
    public function show($id = null)
    {
        $record = $this->financeModel->find($id);

        if (!$record) {
            return $this->failNotFound('Catatan keuangan tidak ditemukan');
        }

        return $this->respond([
            'status'  => true,
            'message' => 'Detail catatan keuangan',
            'data'    => $record,
        ]);
    }

    /**
     * POST /api/finance/records
     * Tambah catatan keuangan manual
     */
    public function create()
    {
        $rules = [
            'type'        => 'required|in_list[income,expense]',
            'category'    => 'required|string',
            'amount'      => 'required|decimal',
            'record_date' => 'required|valid_date',
        ];

        if (!$this->validate($rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $data = $this->request->getJSON(true);

        $recordData = [
            'type'           => $data['type'],
            'category'       => $data['category'],
            'reference_type' => 'manual',
            'reference_id'   => null,
            'amount'         => $data['amount'],
            'description'    => $data['description'] ?? null,
            'record_date'    => $data['record_date'],
            'user_id'        => $data['user_id'] ?? 1,
        ];

        $this->financeModel->insert($recordData);
        $id = $this->financeModel->getInsertID();

        return $this->respondCreated([
            'status'  => true,
            'message' => 'Catatan keuangan berhasil ditambahkan',
            'data'    => $this->financeModel->find($id),
        ]);
    }

    /**
     * PUT /api/finance/records/:id
     * Update catatan keuangan (hanya manual)
     */
    public function update($id = null)
    {
        $record = $this->financeModel->find($id);

        if (!$record) {
            return $this->failNotFound('Catatan keuangan tidak ditemukan');
        }

        if ($record['reference_type'] !== 'manual') {
            return $this->fail('Hanya catatan manual yang bisa diubah');
        }

        $data = $this->request->getJSON(true);

        $this->financeModel->update($id, [
            'type'        => $data['type'] ?? $record['type'],
            'category'    => $data['category'] ?? $record['category'],
            'amount'      => $data['amount'] ?? $record['amount'],
            'description' => $data['description'] ?? $record['description'],
            'record_date' => $data['record_date'] ?? $record['record_date'],
        ]);

        return $this->respond([
            'status'  => true,
            'message' => 'Catatan keuangan berhasil diperbarui',
            'data'    => $this->financeModel->find($id),
        ]);
    }

    /**
     * DELETE /api/finance/records/:id
     * Hapus catatan keuangan (hanya manual)
     */
    public function delete($id = null)
    {
        $record = $this->financeModel->find($id);

        if (!$record) {
            return $this->failNotFound('Catatan keuangan tidak ditemukan');
        }

        if ($record['reference_type'] !== 'manual') {
            return $this->fail('Hanya catatan manual yang bisa dihapus');
        }

        $this->financeModel->delete($id);

        return $this->respondDeleted([
            'status'  => true,
            'message' => 'Catatan keuangan berhasil dihapus',
        ]);
    }

    /**
     * GET /api/finance/profit-loss
     * Laporan Laba Rugi
     */
    public function profitLoss()
    {
        $startDate = $this->request->getGet('start_date') ?? date('Y-m-01');
        $endDate   = $this->request->getGet('end_date') ?? date('Y-m-d');

        $report = $this->financeModel->getProfitLossReport($startDate, $endDate);

        return $this->respond([
            'status'  => true,
            'message' => 'Laporan laba rugi',
            'data'    => $report,
        ]);
    }

    /**
     * GET /api/finance/daily-report
     * Laporan keuangan harian
     */
    public function dailyReport()
    {
        $date = $this->request->getGet('date') ?? date('Y-m-d');

        $report = $this->financeModel->getDailyReport($date);

        return $this->respond([
            'status'  => true,
            'message' => 'Laporan keuangan harian',
            'data'    => $report,
        ]);
    }

    /**
     * GET /api/finance/monthly-report
     * Laporan keuangan bulanan
     */
    public function monthlyReport()
    {
        $year  = (int) ($this->request->getGet('year') ?? date('Y'));
        $month = (int) ($this->request->getGet('month') ?? date('m'));

        $report = $this->financeModel->getMonthlyReport($year, $month);

        return $this->respond([
            'status'  => true,
            'message' => 'Laporan keuangan bulanan',
            'data'    => $report,
        ]);
    }

    /**
     * GET /api/finance/summary
     * Ringkasan keuangan (dashboard)
     */
    public function summary()
    {
        $today      = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $monthEnd   = date('Y-m-t');

        // Ringkasan hari ini
        $todayReport  = $this->financeModel->getDailyReport($today);

        // Ringkasan bulan ini
        $monthlyReport = $this->financeModel->getMonthlyReport((int) date('Y'), (int) date('m'));

        // Penjualan hari ini dari transaksi
        $todaySales       = $this->transactionModel->getTodaySalesTotal();
        $todayTransactions = count($this->transactionModel->getTodayTransactions());

        // Total pembelian bulan ini
        $monthlyPurchase = $this->poModel->getPurchaseTotal($monthStart, $monthEnd);

        return $this->respond([
            'status'  => true,
            'message' => 'Ringkasan keuangan',
            'data'    => [
                'today' => [
                    'income'       => $todayReport['total_income'],
                    'expense'      => $todayReport['total_expense'],
                    'net_profit'   => $todayReport['net_profit'],
                    'sales'        => $todaySales,
                    'transactions' => $todayTransactions,
                ],
                'this_month' => [
                    'income'       => $monthlyReport['total_income'],
                    'expense'      => $monthlyReport['total_expense'],
                    'net_profit'   => $monthlyReport['net_profit'],
                    'purchases'    => $monthlyPurchase,
                ],
            ],
        ]);
    }

    /**
     * GET /api/finance/categories
     * Daftar kategori yang pernah digunakan
     */
    public function categories()
    {
        $type = $this->request->getGet('type');

        $builder = $this->financeModel->select('DISTINCT(category) as category');

        if ($type) {
            $builder = $builder->where('type', $type);
        }

        $categories = $builder->findAll();

        return $this->respond([
            'status'  => true,
            'message' => 'Daftar kategori keuangan',
            'data'    => array_column($categories, 'category'),
        ]);
    }
}
