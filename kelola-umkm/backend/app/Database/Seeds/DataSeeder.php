<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DataSeeder extends Seeder
{
    public function run()
    {
        // =========================================================
        // TRANSAKSI POS (Seeder)
        // =========================================================

        $transactions = [
            [
                'id'             => 1,
                'invoice_number' => 'INV-20260716-0001',
                'user_id'        => 1,
                'customer_name'  => 'Budi Santoso',
                'total_amount'   => 150000.00,
                'discount'       => 5000.00,
                'tax'            => 0.00,
                'grand_total'    => 145000.00,
                'payment_method' => 'cash',
                'payment_amount' => 150000.00,
                'change_amount'  => 5000.00,
                'status'         => 'completed',
                'notes'          => 'Pembelian harian',
                'created_at'     => '2026-07-16 08:30:00',
                'updated_at'     => '2026-07-16 08:30:00',
            ],
            [
                'id'             => 2,
                'invoice_number' => 'INV-20260716-0002',
                'user_id'        => 1,
                'customer_name'  => 'Siti Aminah',
                'total_amount'   => 275000.00,
                'discount'       => 0.00,
                'tax'            => 0.00,
                'grand_total'    => 275000.00,
                'payment_method' => 'qris',
                'payment_amount' => 275000.00,
                'change_amount'  => 0.00,
                'status'         => 'completed',
                'notes'          => null,
                'created_at'     => '2026-07-16 10:15:00',
                'updated_at'     => '2026-07-16 10:15:00',
            ],
            [
                'id'             => 3,
                'invoice_number' => 'INV-20260716-0003',
                'user_id'        => 1,
                'customer_name'  => null,
                'total_amount'   => 50000.00,
                'discount'       => 0.00,
                'tax'            => 0.00,
                'grand_total'    => 50000.00,
                'payment_method' => 'cash',
                'payment_amount' => 50000.00,
                'change_amount'  => 0.00,
                'status'         => 'completed',
                'notes'          => 'Walk-in customer',
                'created_at'     => '2026-07-16 14:00:00',
                'updated_at'     => '2026-07-16 14:00:00',
            ],
            [
                'id'             => 4,
                'invoice_number' => 'INV-20260717-0001',
                'user_id'        => 1,
                'customer_name'  => 'Andi Pratama',
                'total_amount'   => 420000.00,
                'discount'       => 20000.00,
                'tax'            => 0.00,
                'grand_total'    => 400000.00,
                'payment_method' => 'transfer',
                'payment_amount' => 400000.00,
                'change_amount'  => 0.00,
                'status'         => 'completed',
                'notes'          => 'Pelanggan tetap',
                'created_at'     => '2026-07-17 09:00:00',
                'updated_at'     => '2026-07-17 09:00:00',
            ],
            [
                'id'             => 5,
                'invoice_number' => 'INV-20260717-0002',
                'user_id'        => 1,
                'customer_name'  => 'Dewi Lestari',
                'total_amount'   => 85000.00,
                'discount'       => 0.00,
                'tax'            => 0.00,
                'grand_total'    => 85000.00,
                'payment_method' => 'debit',
                'payment_amount' => 85000.00,
                'change_amount'  => 0.00,
                'status'         => 'cancelled',
                'notes'          => 'Dibatalkan karena stok habis',
                'created_at'     => '2026-07-17 11:30:00',
                'updated_at'     => '2026-07-17 11:35:00',
            ],
        ];

        $this->db->table('transactions')->insertBatch($transactions);

        // =========================================================
        // TRANSACTION ITEMS
        // =========================================================

        $transactionItems = [
            // Transaksi 1
            ['transaction_id' => 1, 'product_id' => 1, 'product_name' => 'Beras Premium 5kg',   'quantity' => 2, 'unit_price' => 65000.00, 'discount' => 0.00,    'subtotal' => 130000.00, 'created_at' => '2026-07-16 08:30:00', 'updated_at' => '2026-07-16 08:30:00'],
            ['transaction_id' => 1, 'product_id' => 2, 'product_name' => 'Minyak Goreng 1L',    'quantity' => 1, 'unit_price' => 20000.00, 'discount' => 0.00,    'subtotal' => 20000.00,  'created_at' => '2026-07-16 08:30:00', 'updated_at' => '2026-07-16 08:30:00'],
            // Transaksi 2
            ['transaction_id' => 2, 'product_id' => 3, 'product_name' => 'Gula Pasir 1kg',      'quantity' => 3, 'unit_price' => 15000.00, 'discount' => 0.00,    'subtotal' => 45000.00,  'created_at' => '2026-07-16 10:15:00', 'updated_at' => '2026-07-16 10:15:00'],
            ['transaction_id' => 2, 'product_id' => 4, 'product_name' => 'Susu UHT 1L',         'quantity' => 5, 'unit_price' => 18000.00, 'discount' => 0.00,    'subtotal' => 90000.00,  'created_at' => '2026-07-16 10:15:00', 'updated_at' => '2026-07-16 10:15:00'],
            ['transaction_id' => 2, 'product_id' => 5, 'product_name' => 'Tepung Terigu 1kg',   'quantity' => 4, 'unit_price' => 12000.00, 'discount' => 0.00,    'subtotal' => 48000.00,  'created_at' => '2026-07-16 10:15:00', 'updated_at' => '2026-07-16 10:15:00'],
            ['transaction_id' => 2, 'product_id' => 6, 'product_name' => 'Kopi Bubuk 250g',     'quantity' => 2, 'unit_price' => 46000.00, 'discount' => 0.00,    'subtotal' => 92000.00,  'created_at' => '2026-07-16 10:15:00', 'updated_at' => '2026-07-16 10:15:00'],
            // Transaksi 3
            ['transaction_id' => 3, 'product_id' => 7, 'product_name' => 'Sabun Mandi Cair',    'quantity' => 2, 'unit_price' => 25000.00, 'discount' => 0.00,    'subtotal' => 50000.00,  'created_at' => '2026-07-16 14:00:00', 'updated_at' => '2026-07-16 14:00:00'],
            // Transaksi 4
            ['transaction_id' => 4, 'product_id' => 1, 'product_name' => 'Beras Premium 5kg',   'quantity' => 5, 'unit_price' => 65000.00, 'discount' => 0.00,    'subtotal' => 325000.00, 'created_at' => '2026-07-17 09:00:00', 'updated_at' => '2026-07-17 09:00:00'],
            ['transaction_id' => 4, 'product_id' => 8, 'product_name' => 'Telur Ayam 1kg',      'quantity' => 3, 'unit_price' => 28000.00, 'discount' => 0.00,    'subtotal' => 84000.00,  'created_at' => '2026-07-17 09:00:00', 'updated_at' => '2026-07-17 09:00:00'],
            ['transaction_id' => 4, 'product_id' => 9, 'product_name' => 'Indomie Goreng (5pc)', 'quantity' => 1, 'unit_price' => 14000.00, 'discount' => 3000.00, 'subtotal' => 11000.00,  'created_at' => '2026-07-17 09:00:00', 'updated_at' => '2026-07-17 09:00:00'],
            // Transaksi 5 (cancelled)
            ['transaction_id' => 5, 'product_id' => 10, 'product_name' => 'Air Mineral 600ml',  'quantity' => 10, 'unit_price' => 3500.00, 'discount' => 0.00,    'subtotal' => 35000.00,  'created_at' => '2026-07-17 11:30:00', 'updated_at' => '2026-07-17 11:30:00'],
            ['transaction_id' => 5, 'product_id' => 6,  'product_name' => 'Kopi Bubuk 250g',    'quantity' => 1,  'unit_price' => 46000.00, 'discount' => 0.00,    'subtotal' => 46000.00,  'created_at' => '2026-07-17 11:30:00', 'updated_at' => '2026-07-17 11:30:00'],
        ];

        $this->db->table('transaction_items')->insertBatch($transactionItems);

        // =========================================================
        // PURCHASE ORDERS
        // =========================================================

        $purchaseOrders = [
            [
                'id'            => 1,
                'po_number'     => 'PO-20260715-0001',
                'supplier_id'   => 1,
                'user_id'       => 1,
                'total_amount'  => 3250000.00,
                'status'        => 'received',
                'notes'         => 'Restock bulanan beras dan minyak',
                'order_date'    => '2026-07-15',
                'received_date' => '2026-07-16',
                'created_at'    => '2026-07-15 10:00:00',
                'updated_at'    => '2026-07-16 09:00:00',
            ],
            [
                'id'            => 2,
                'po_number'     => 'PO-20260716-0001',
                'supplier_id'   => 2,
                'user_id'       => 1,
                'total_amount'  => 1500000.00,
                'status'        => 'ordered',
                'notes'         => 'Pesanan susu dan telur',
                'order_date'    => '2026-07-16',
                'received_date' => null,
                'created_at'    => '2026-07-16 11:00:00',
                'updated_at'    => '2026-07-16 11:00:00',
            ],
            [
                'id'            => 3,
                'po_number'     => 'PO-20260717-0001',
                'supplier_id'   => 1,
                'user_id'       => 1,
                'total_amount'  => 750000.00,
                'status'        => 'draft',
                'notes'         => 'Draft pesanan gula dan tepung',
                'order_date'    => '2026-07-17',
                'received_date' => null,
                'created_at'    => '2026-07-17 08:00:00',
                'updated_at'    => '2026-07-17 08:00:00',
            ],
        ];

        $this->db->table('purchase_orders')->insertBatch($purchaseOrders);

        // =========================================================
        // PURCHASE ORDER ITEMS
        // =========================================================

        $poItems = [
            // PO 1
            ['purchase_order_id' => 1, 'product_id' => 1, 'product_name' => 'Beras Premium 5kg', 'quantity' => 50, 'unit_price' => 55000.00, 'subtotal' => 2750000.00, 'received_quantity' => 50, 'created_at' => '2026-07-15 10:00:00', 'updated_at' => '2026-07-16 09:00:00'],
            ['purchase_order_id' => 1, 'product_id' => 2, 'product_name' => 'Minyak Goreng 1L',  'quantity' => 30, 'unit_price' => 16000.00, 'subtotal' => 480000.00,  'received_quantity' => 30, 'created_at' => '2026-07-15 10:00:00', 'updated_at' => '2026-07-16 09:00:00'],
            // PO 2
            ['purchase_order_id' => 2, 'product_id' => 4, 'product_name' => 'Susu UHT 1L',       'quantity' => 50, 'unit_price' => 14000.00, 'subtotal' => 700000.00,  'received_quantity' => 0,  'created_at' => '2026-07-16 11:00:00', 'updated_at' => '2026-07-16 11:00:00'],
            ['purchase_order_id' => 2, 'product_id' => 8, 'product_name' => 'Telur Ayam 1kg',    'quantity' => 40, 'unit_price' => 20000.00, 'subtotal' => 800000.00,  'received_quantity' => 0,  'created_at' => '2026-07-16 11:00:00', 'updated_at' => '2026-07-16 11:00:00'],
            // PO 3 (draft)
            ['purchase_order_id' => 3, 'product_id' => 3, 'product_name' => 'Gula Pasir 1kg',    'quantity' => 30, 'unit_price' => 12000.00, 'subtotal' => 360000.00,  'received_quantity' => 0,  'created_at' => '2026-07-17 08:00:00', 'updated_at' => '2026-07-17 08:00:00'],
            ['purchase_order_id' => 3, 'product_id' => 5, 'product_name' => 'Tepung Terigu 1kg', 'quantity' => 40, 'unit_price' => 9500.00,  'subtotal' => 380000.00,  'received_quantity' => 0,  'created_at' => '2026-07-17 08:00:00', 'updated_at' => '2026-07-17 08:00:00'],
        ];

        $this->db->table('purchase_order_items')->insertBatch($poItems);

        // =========================================================
        // STOCK OPNAMES
        // =========================================================

        $stockOpnames = [
            [
                'id'             => 1,
                'opname_number'  => 'SO-20260716-0001',
                'user_id'        => 1,
                'status'         => 'completed',
                'notes'          => 'Stock opname mingguan',
                'opname_date'    => '2026-07-16',
                'completed_date' => '2026-07-16',
                'created_at'     => '2026-07-16 16:00:00',
                'updated_at'     => '2026-07-16 17:00:00',
            ],
            [
                'id'             => 2,
                'opname_number'  => 'SO-20260717-0001',
                'user_id'        => 1,
                'status'         => 'in_progress',
                'notes'          => 'Pengecekan stok gudang utama',
                'opname_date'    => '2026-07-17',
                'completed_date' => null,
                'created_at'     => '2026-07-17 14:00:00',
                'updated_at'     => '2026-07-17 14:00:00',
            ],
        ];

        $this->db->table('stock_opnames')->insertBatch($stockOpnames);

        // =========================================================
        // STOCK OPNAME ITEMS
        // =========================================================

        $opnameItems = [
            // Opname 1 (completed)
            ['stock_opname_id' => 1, 'product_id' => 1, 'product_name' => 'Beras Premium 5kg', 'system_stock' => 48, 'actual_stock' => 47, 'difference' => -1, 'notes' => 'Selisih 1 unit, kemungkinan rusak',        'created_at' => '2026-07-16 16:00:00', 'updated_at' => '2026-07-16 17:00:00'],
            ['stock_opname_id' => 1, 'product_id' => 2, 'product_name' => 'Minyak Goreng 1L',  'system_stock' => 30, 'actual_stock' => 30, 'difference' => 0,  'notes' => 'Stok sesuai',                               'created_at' => '2026-07-16 16:00:00', 'updated_at' => '2026-07-16 17:00:00'],
            ['stock_opname_id' => 1, 'product_id' => 3, 'product_name' => 'Gula Pasir 1kg',    'system_stock' => 25, 'actual_stock' => 26, 'difference' => 1,  'notes' => 'Lebih 1 unit, kemungkinan salah input sebelumnya', 'created_at' => '2026-07-16 16:00:00', 'updated_at' => '2026-07-16 17:00:00'],
            // Opname 2 (in_progress)
            ['stock_opname_id' => 2, 'product_id' => 4, 'product_name' => 'Susu UHT 1L',       'system_stock' => 45, 'actual_stock' => 44, 'difference' => -1, 'notes' => 'Cek ulang',                                  'created_at' => '2026-07-17 14:00:00', 'updated_at' => '2026-07-17 14:00:00'],
            ['stock_opname_id' => 2, 'product_id' => 5, 'product_name' => 'Tepung Terigu 1kg', 'system_stock' => 36, 'actual_stock' => 36, 'difference' => 0,  'notes' => null,                                          'created_at' => '2026-07-17 14:00:00', 'updated_at' => '2026-07-17 14:00:00'],
            ['stock_opname_id' => 2, 'product_id' => 6, 'product_name' => 'Kopi Bubuk 250g',   'system_stock' => 20, 'actual_stock' => 18, 'difference' => -2, 'notes' => 'Selisih 2, perlu investigasi',                'created_at' => '2026-07-17 14:00:00', 'updated_at' => '2026-07-17 14:00:00'],
        ];

        $this->db->table('stock_opname_items')->insertBatch($opnameItems);

        // =========================================================
        // FINANCE RECORDS
        // =========================================================

        $financeRecords = [
            // Income dari penjualan
            ['type' => 'income',  'category' => 'Penjualan',       'reference_type' => 'transaction',    'reference_id' => 1, 'amount' => 145000.00,  'description' => 'Pendapatan dari transaksi penjualan',    'record_date' => '2026-07-16', 'user_id' => 1, 'created_at' => '2026-07-16 08:30:00', 'updated_at' => '2026-07-16 08:30:00'],
            ['type' => 'income',  'category' => 'Penjualan',       'reference_type' => 'transaction',    'reference_id' => 2, 'amount' => 275000.00,  'description' => 'Pendapatan dari transaksi penjualan',    'record_date' => '2026-07-16', 'user_id' => 1, 'created_at' => '2026-07-16 10:15:00', 'updated_at' => '2026-07-16 10:15:00'],
            ['type' => 'income',  'category' => 'Penjualan',       'reference_type' => 'transaction',    'reference_id' => 3, 'amount' => 50000.00,   'description' => 'Pendapatan dari transaksi penjualan',    'record_date' => '2026-07-16', 'user_id' => 1, 'created_at' => '2026-07-16 14:00:00', 'updated_at' => '2026-07-16 14:00:00'],
            ['type' => 'income',  'category' => 'Penjualan',       'reference_type' => 'transaction',    'reference_id' => 4, 'amount' => 400000.00,  'description' => 'Pendapatan dari transaksi penjualan',    'record_date' => '2026-07-17', 'user_id' => 1, 'created_at' => '2026-07-17 09:00:00', 'updated_at' => '2026-07-17 09:00:00'],
            // Expense dari purchase order
            ['type' => 'expense', 'category' => 'Pembelian Barang', 'reference_type' => 'purchase_order', 'reference_id' => 1, 'amount' => 3250000.00, 'description' => 'Pengeluaran pembelian barang dari supplier', 'record_date' => '2026-07-16', 'user_id' => 1, 'created_at' => '2026-07-16 09:00:00', 'updated_at' => '2026-07-16 09:00:00'],
            // Expense manual
            ['type' => 'expense', 'category' => 'Listrik',         'reference_type' => 'manual',         'reference_id' => null, 'amount' => 350000.00,  'description' => 'Pembayaran listrik bulan Juli',          'record_date' => '2026-07-15', 'user_id' => 1, 'created_at' => '2026-07-15 08:00:00', 'updated_at' => '2026-07-15 08:00:00'],
            ['type' => 'expense', 'category' => 'Gaji Karyawan',   'reference_type' => 'manual',         'reference_id' => null, 'amount' => 2500000.00, 'description' => 'Gaji karyawan bulan Juli',               'record_date' => '2026-07-15', 'user_id' => 1, 'created_at' => '2026-07-15 09:00:00', 'updated_at' => '2026-07-15 09:00:00'],
            ['type' => 'expense', 'category' => 'Sewa Tempat',     'reference_type' => 'manual',         'reference_id' => null, 'amount' => 1500000.00, 'description' => 'Sewa ruko bulan Juli',                   'record_date' => '2026-07-01', 'user_id' => 1, 'created_at' => '2026-07-01 08:00:00', 'updated_at' => '2026-07-01 08:00:00'],
            ['type' => 'income',  'category' => 'Lain-lain',       'reference_type' => 'manual',         'reference_id' => null, 'amount' => 100000.00,  'description' => 'Pendapatan dari jasa pengiriman',        'record_date' => '2026-07-16', 'user_id' => 1, 'created_at' => '2026-07-16 15:00:00', 'updated_at' => '2026-07-16 15:00:00'],
        ];

        $this->db->table('finance_records')->insertBatch($financeRecords);

        echo "Seeder berhasil dijalankan!\n";
        echo "- 5 Transaksi\n";
        echo "- 12 Transaction Items\n";
        echo "- 3 Purchase Orders\n";
        echo "- 6 Purchase Order Items\n";
        echo "- 2 Stock Opnames\n";
        echo "- 6 Stock Opname Items\n";
        echo "- 9 Finance Records\n";
    }
}
