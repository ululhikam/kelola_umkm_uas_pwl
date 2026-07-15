<?php

/**
 * Route definitions untuk fitur POS, Inventory, dan Finance
 * Tambahkan isi file ini ke app/Config/Routes.php
 *
 * Author: Ulul Hikam
 */

// =========================================================
// POS ROUTES (feature/pos)
// =========================================================

$routes->group('api/pos', ['namespace' => 'App\Controllers', 'filter' => 'auth'], function ($routes) {
    // Transaksi
    $routes->get('transactions', 'PosController::index');
    $routes->get('transactions/(:num)', 'PosController::show/$1');
    $routes->post('checkout', 'PosController::checkout');
    $routes->put('transactions/(:num)/cancel', 'PosController::cancel/$1');

    // Laporan
    $routes->get('today-summary', 'PosController::todaySummary');
    $routes->get('sales-report', 'PosController::salesReport');
});

// =========================================================
// INVENTORY ROUTES (feature/inventory)
// =========================================================

$routes->group('api/inventory', ['namespace' => 'App\Controllers', 'filter' => 'auth'], function ($routes) {
    // Purchase Order
    $routes->get('purchase-orders', 'InventoryController::purchaseOrders');
    $routes->get('purchase-orders/(:num)', 'InventoryController::purchaseOrderDetail/$1');
    $routes->post('purchase-orders', 'InventoryController::createPurchaseOrder');
    $routes->put('purchase-orders/(:num)/receive', 'InventoryController::receivePurchaseOrder/$1');
    $routes->put('purchase-orders/(:num)/cancel', 'InventoryController::cancelPurchaseOrder/$1');

    // Stock Opname
    $routes->get('stock-opnames', 'InventoryController::stockOpnames');
    $routes->get('stock-opnames/(:num)', 'InventoryController::stockOpnameDetail/$1');
    $routes->post('stock-opnames', 'InventoryController::createStockOpname');
    $routes->put('stock-opnames/(:num)/complete', 'InventoryController::completeStockOpname/$1');
    $routes->put('stock-opnames/(:num)/cancel', 'InventoryController::cancelStockOpname/$1');
});

// =========================================================
// FINANCE ROUTES (feature/finance)
// =========================================================

$routes->group('api/finance', ['namespace' => 'App\Controllers', 'filter' => 'auth'], function ($routes) {
    // Catatan Keuangan CRUD
    $routes->get('records', 'FinanceController::index');
    $routes->get('records/(:num)', 'FinanceController::show/$1');
    $routes->post('records', 'FinanceController::create');
    $routes->put('records/(:num)', 'FinanceController::update/$1');
    $routes->delete('records/(:num)', 'FinanceController::delete/$1');

    // Laporan Keuangan
    $routes->get('profit-loss', 'FinanceController::profitLoss');
    $routes->get('daily-report', 'FinanceController::dailyReport');
    $routes->get('monthly-report', 'FinanceController::monthlyReport');
    $routes->get('summary', 'FinanceController::summary');
    $routes->get('categories', 'FinanceController::categories');
});
