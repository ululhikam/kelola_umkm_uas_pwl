<?php

namespace App\Models;

use CodeIgniter\Model;

class TransactionModel extends Model
{
    protected $table            = 'transactions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'invoice_number',
        'user_id',
        'customer_name',
        'total_amount',
        'discount',
        'tax',
        'grand_total',
        'payment_method',
        'payment_amount',
        'change_amount',
        'status',
        'notes',
    ];

    protected $validationRules = [
        'invoice_number' => 'required|is_unique[transactions.invoice_number,id,{id}]',
        'user_id'        => 'required|integer',
        'grand_total'    => 'required|decimal',
        'payment_method' => 'required|in_list[cash,transfer,qris,debit]',
        'status'         => 'required|in_list[completed,pending,cancelled,refunded]',
    ];

    protected $validationMessages = [
        'invoice_number' => [
            'required'  => 'Nomor invoice wajib diisi.',
            'is_unique' => 'Nomor invoice sudah digunakan.',
        ],
    ];

    /**
     * Generate nomor invoice otomatis
     * Format: INV-YYYYMMDD-XXXX
     */
    public function generateInvoiceNumber(): string
    {
        $date   = date('Ymd');
        $prefix = "INV-{$date}-";

        $lastTransaction = $this->like('invoice_number', $prefix, 'after')
                                ->orderBy('id', 'DESC')
                                ->first();

        if ($lastTransaction) {
            $lastNumber = (int) substr($lastTransaction['invoice_number'], -4);
            $newNumber  = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Ambil transaksi beserta items
     */
    public function getTransactionWithItems(int $id): ?array
    {
        $transaction = $this->find($id);

        if (!$transaction) {
            return null;
        }

        $itemModel = new TransactionItemModel();
        $transaction['items'] = $itemModel->where('transaction_id', $id)->findAll();

        return $transaction;
    }

    /**
     * Ambil transaksi hari ini
     */
    public function getTodayTransactions(): array
    {
        return $this->where('DATE(created_at)', date('Y-m-d'))
                    ->where('status', 'completed')
                    ->findAll();
    }

    /**
     * Hitung total penjualan hari ini
     */
    public function getTodaySalesTotal(): float
    {
        $result = $this->selectSum('grand_total')
                       ->where('DATE(created_at)', date('Y-m-d'))
                       ->where('status', 'completed')
                       ->first();

        return (float) ($result['grand_total'] ?? 0);
    }

    /**
     * Laporan penjualan per periode
     */
    public function getSalesReport(string $startDate, string $endDate): array
    {
        return $this->select('DATE(created_at) as tanggal, COUNT(*) as jumlah_transaksi, SUM(grand_total) as total_penjualan')
                    ->where('status', 'completed')
                    ->where('DATE(created_at) >=', $startDate)
                    ->where('DATE(created_at) <=', $endDate)
                    ->groupBy('DATE(created_at)')
                    ->orderBy('tanggal', 'ASC')
                    ->findAll();
    }
}
