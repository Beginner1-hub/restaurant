<?php
require_once __DIR__ . '/../app/bootstrap.php';
header('Content-Type: application/json');
if (empty($_SESSION['user_id'])) { echo json_encode(['ready_count'=>0]); exit; }
$count = OrderModel::readyCountForWaiter(AuthMiddleware::userId());
echo json_encode(['ready_count' => $count]);
