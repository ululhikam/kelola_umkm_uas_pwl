<?php

namespace App\Models;

use CodeIgniter\Model;

class FinanceModel extends Model
{
    protected $table            = 'finance_records';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'type',
        'category',
        'reference_type',
        'reference_id',
        'amount',
        'description',
        'record_date',
        'user_id',
    ];

    protected $validationRules = [
        'type'        => 'required|in_list[income,expense]',
        'category'    => 'required|string',
        'amount'      => 'required|decimal',
        'record_date' => 'required|valid_date',
        'user_id'     => 'required|integer',
    ];

    /**
     * Total pemasukan per periode
     */
    public function getTotalIncome(string $startDate, string $endDate): float
    {
        $result = $this->selectSum('amount')
                       ->where('type', 'income')
                       ->where('record_date >=', $startDate)
                       ->where('record_date <=', $endDate)
                       ->first();

        return (float) ($result['amount'] ?? 0);
    }

    /**
     * Total pengeluaran per periode
     */
    public function getTotalExpense(string $startDate, string $endDate): float
    {
        $result = $this->selectSum('amount')
                       ->where('type', 'expense')
                       ->where('record_date >=', $startDate)
                       ->where('record_date <=', $endDate)
                       ->first();

        return (float) ($result['amount'] ?? 0);
    }

    /**
     * Laporan Laba Rugi per periode
     */
    public function getProfitLossReport(string $startDate, string $endDate): array
    {
        $income  = $this->getTotalIncome($startDate, $endDate);
        $expense = $this->getTotalExpense($startDate, $endDate);

        $incomeByCategory = $this->select('category, SUM(amount) as total')
                                 ->where('type', 'income')
                                 ->where('record_date >=', $startDate)
                                 ->where('record_date <=', $endDate)
                                 ->groupBy('category')
                                 ->findAll();

        $expenseByCategory = $this->select('category, SUM(amount) as total')
                                  ->where('type', 'expense')
                                  ->where('record_date >=', $startDate)
                                  ->where('record_date <=', $endDate)
                                  ->groupBy('category')
                                  ->findAll();

        return [
            'period'      => [
                'start' => $startDate,
                'end'   => $endDate,
            ],
            'total_income'        => $income,
            'total_expense'       => $expense,
            'net_profit'          => $income - $expense,
            'income_by_category'  => $incomeByCategory,
            'expense_by_category' => $expenseByCategory,
        ];
    }

    /**
     * Laporan keuangan harian
     */
    public function getDailyReport(string $date): array
    {
        $records = $this->where('record_date', $date)
                        ->orderBy('created_at', 'ASC')
                        ->findAll();

        $income  = array_sum(array_column(array_filter($records, fn($r) => $r['type'] === 'income'), 'amount'));
        $expense = array_sum(array_column(array_filter($records, fn($r) => $r['type'] === 'expense'), 'amount'));

        return [
            'date'         => $date,
            'records'      => $records,
            'total_income'  => $income,
            'total_expense' => $expense,
            'net_profit'    => $income - $expense,
        ];
    }

    /**
     * Laporan keuangan bulanan
     */
    public function getMonthlyReport(int $year, int $month): array
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate   = date('Y-m-t', strtotime($startDate));

        return $this->getProfitLossReport($startDate, $endDate);
    }

    /**
     * Catat income dari transaksi POS
     */
    public function recordSaleIncome(int $transactionId, float $amount, int $userId): bool
    {
        return $this->insert([
            'type'           => 'income',
            'category'       => 'Penjualan',
            'reference_type' => 'transaction',
            'reference_id'   => $transactionId,
            'amount'         => $amount,
            'description'    => 'Pendapatan dari transaksi penjualan',
            'record_date'    => date('Y-m-d'),
            'user_id'        => $userId,
        ]);
    }

    /**
     * Catat expense dari purchase order
     */
    public function recordPurchaseExpense(int $poId, float $amount, int $userId): bool
    {
        return $this->insert([
            'type'           => 'expense',
            'category'       => 'Pembelian Barang',
            'reference_type' => 'purchase_order',
            'reference_id'   => $poId,
            'amount'         => $amount,
            'description'    => 'Pengeluaran pembelian barang dari supplier',
            'record_date'    => date('Y-m-d'),
            'user_id'        => $userId,
        ]);
    }
}
