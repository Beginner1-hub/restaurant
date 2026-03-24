<?php
// ============================================================
// app/bootstrap.php
// Every page does: require_once __DIR__ . '/../app/bootstrap.php';
// (adjust path depth as needed)
// ============================================================

require_once __DIR__ . '/../config/app.php';
configure_session();
session_start();

// Core class loader — simple explicit autoload
$classes = [
    'Database'         => __DIR__ . '/Database.php',
    'AuthMiddleware'   => __DIR__ . '/middleware/AuthMiddleware.php',
    'CsrfMiddleware'   => __DIR__ . '/middleware/CsrfMiddleware.php',
    'UserModel'        => __DIR__ . '/models/UserModel.php',
    'TableModel'       => __DIR__ . '/models/TableModel.php',
    'MenuModel'        => __DIR__ . '/models/MenuModel.php',
    'OrderModel'       => __DIR__ . '/models/OrderModel.php',
    'BookingModel'     => __DIR__ . '/models/BookingModel.php',
    'AuditLogger'      => __DIR__ . '/services/AuditLogger.php',
    'BillingService'   => __DIR__ . '/services/BillingService.php',
    'ReportService'    => __DIR__ . '/services/ReportService.php',
    'AuthController'   => __DIR__ . '/controllers/AuthController.php',
    'OrderController'  => __DIR__ . '/controllers/OrderController.php',
];
foreach ($classes as $class => $file) {
    if (!class_exists($class)) require_once $file;
}

// Global helper
function fmt(float $n): string { return CURRENCY . number_format($n, 2); }
function ageMin(string $ts): int { return (int)((time() - strtotime($ts)) / 60); }
function timeAgo(string $ts): string {
    $m = ageMin($ts);
    if ($m < 1)  return 'just now';
    if ($m < 60) return "{$m}m ago";
    return floor($m/60).'h '.($m%60).'m ago';
}
