<?php
// ============================================================
// app/controllers/OrderController.php
// ============================================================
declare(strict_types=1);

class OrderController
{
    public static function create(int $tableId, int $waiterId, array $items, string $notes = '', int $covers = 1): array
    {
        if ($tableId <= 0) return ['success'=>false,'error'=>'Invalid table.'];
        if (empty($items))  return ['success'=>false,'error'=>'Please add at least one item.'];

        $clean = [];
        foreach ($items as $item) {
            $mid = (int)($item['menu_id'] ?? 0);
            $qty = (int)($item['qty']     ?? 0);
            if ($mid > 0 && $qty > 0 && $qty <= 50)
                $clean[] = ['menu_id'=>$mid,'qty'=>$qty,'special'=>substr(trim($item['special'] ?? ''),0,255)];
        }
        if (empty($clean)) return ['success'=>false,'error'=>'No valid items in order.'];

        $table = TableModel::find($tableId);
        if (!$table) return ['success'=>false,'error'=>'Table not found.'];

        try {
            $orderId = Database::transaction(function() use ($tableId,$waiterId,$clean,$notes,$covers) {
                $subtotal  = 0.0;
                $menuItems = [];
                foreach ($clean as $item) {
                    $menu = MenuModel::find($item['menu_id']);
                    if (!$menu || !$menu['available']) throw new RuntimeException("Item #{$item['menu_id']} unavailable.");
                    $menuItems[$item['menu_id']] = $menu;
                    $subtotal += (float)$menu['price'] * $item['qty'];
                }
                $sub   = round($subtotal, 2);
                $vat   = round($sub * VAT_RATE, 2);
                $svc   = round($sub * SERVICE_RATE, 2);
                $total = round($sub + $vat + $svc, 2);

                Database::query(
                    'INSERT INTO orders (table_id,waiter_id,notes,subtotal,vat,service_charge,total,cover_count) VALUES (?,?,?,?,?,?,?,?)',
                    [$tableId,$waiterId,$notes,$sub,$vat,$svc,$total,max(1,$covers)]);
                $orderId = Database::lastInsertId();

                foreach ($clean as $item) {
                    $menu = $menuItems[$item['menu_id']];
                    $up   = (float)$menu['price'];
                    Database::query(
                        'INSERT INTO order_items (order_id,menu_item_id,qty,unit_price,line_total,special_request) VALUES (?,?,?,?,?,?)',
                        [$orderId,$item['menu_id'],$item['qty'],$up,round($up*$item['qty'],2),$item['special'] ?: null]);
                }
                TableModel::setStatus($tableId,'occupied',date('Y-m-d H:i:s'));
                return $orderId;
            });
            AuditLogger::log('ORDER_CREATED', AuthMiddleware::userId(), 'order', ['table_id'=>$tableId,'items'=>count($clean)], $orderId);
            return ['success'=>true,'order_id'=>$orderId];
        } catch (RuntimeException $e) {
            return ['success'=>false,'error'=>$e->getMessage()];
        } catch (Throwable $e) {
            error_log('[OrderController] '.$e->getMessage());
            return ['success'=>false,'error'=>'Could not create order. Please try again.'];
        }
    }

    public static function updateStatus(int $orderId, string $status): array
    {
        $allowed = ['pending','preparing','ready','served','cancelled'];
        if (!in_array($status, $allowed, true)) return ['success'=>false,'error'=>'Invalid status.'];

        $order = OrderModel::find($orderId);
        if (!$order) return ['success'=>false,'error'=>'Order not found.'];
        if ($order['paid']) return ['success'=>false,'error'=>'Cannot change status of a paid order.'];

        $roleAllowed = [
            'Kitchen' => ['preparing','ready'],
            'Waiter'  => ['served'],
            'Admin'   => $allowed,
            'Cashier' => ['served'],
        ];
        if (!in_array($status, $roleAllowed[AuthMiddleware::role()] ?? [], true))
            return ['success'=>false,'error'=>'Your role cannot set this status.'];

        Database::query('UPDATE orders SET status=? WHERE id=?', [$status, $orderId]);
        AuditLogger::log('ORDER_STATUS', AuthMiddleware::userId(), 'order', ['old'=>$order['status'],'new'=>$status], $orderId);
        return ['success'=>true];
    }
}
