<?php
// ============================================================
// app/services/BillingService.php
// ============================================================
declare(strict_types=1);

class BillingService
{
    public static function fmt(float $n): string
    {
        return CURRENCY . number_format($n, 2);
    }

    public static function calcTotals(float $subtotal, float $discountAmount = 0): array
    {
        $sub   = max(0, round($subtotal - $discountAmount, 2));
        $vat   = round($sub * VAT_RATE, 2);
        $svc   = round($sub * SERVICE_RATE, 2);
        return ['subtotal' => $sub, 'vat' => $vat, 'service_charge' => $svc, 'total' => round($sub + $vat + $svc, 2)];
    }

    public static function validateDiscount(string $code, float $subtotal): array
    {
        $code = strtoupper(trim($code));
        $disc = Database::fetchOne(
            "SELECT * FROM discounts WHERE code=? AND is_active=1
             AND (valid_from IS NULL OR valid_from<=CURDATE())
             AND (valid_until IS NULL OR valid_until>=CURDATE())
             AND (max_uses IS NULL OR uses_count < max_uses)", [$code]);
        if (!$disc) return ['valid'=>false,'amount'=>0,'error'=>'Invalid or expired discount code.'];
        if ($subtotal < (float)$disc['min_spend'])
            return ['valid'=>false,'amount'=>0,'error'=>'Minimum spend of '.self::fmt($disc['min_spend']).' required.'];
        $amount = $disc['type'] === 'percent'
            ? round($subtotal * ((float)$disc['value'] / 100), 2)
            : min((float)$disc['value'], $subtotal);
        return ['valid'=>true,'discount'=>$disc,'amount'=>$amount,'error'=>''];
    }

    public static function processPayment(int $orderId, string $method, float $amountPaid, ?string $discountCode = null): array
    {
        $order = OrderModel::find($orderId);
        if (!$order) return ['success'=>false,'error'=>'Order not found.'];
        if ($order['paid']) return ['success'=>false,'error'=>'Order already paid.'];

        $discountAmount = 0.0;
        $discountId     = null;

        if ($discountCode) {
            $dr = self::validateDiscount($discountCode, (float)$order['subtotal']);
            if ($dr['valid']) {
                $discountAmount = $dr['amount'];
                $discountId     = $dr['discount']['id'];
            }
        }

        $totals = self::calcTotals((float)$order['subtotal'], $discountAmount);

        if ($amountPaid < $totals['total']) {
            return ['success'=>false,'error'=>'Payment of '.self::fmt($amountPaid).' is short of '.self::fmt($totals['total'])];
        }

        try {
            Database::transaction(function() use ($orderId,$order,$method,$amountPaid,$discountId,$discountAmount,$totals) {
                if ($discountId) {
                    Database::query('UPDATE orders SET discount_id=?,discount_amount=?,vat=?,service_charge=?,total=? WHERE id=?',
                        [$discountId,$discountAmount,$totals['vat'],$totals['service_charge'],$totals['total'],$orderId]);
                    Database::query('UPDATE discounts SET uses_count=uses_count+1 WHERE id=?', [$discountId]);
                }
                Database::query('INSERT INTO payments (order_id,amount,method,processed_by) VALUES (?,?,?,?)',
                    [$orderId, $amountPaid, $method, AuthMiddleware::userId()]);
                Database::query("UPDATE orders SET paid=1,paid_at=NOW() WHERE id=?", [$orderId]);
                TableModel::setStatus($order['table_id'], 'available', null);
            });
            AuditLogger::log('PAYMENT_PROCESSED', AuthMiddleware::userId(), 'order', ['order_id'=>$orderId,'method'=>$method,'amount'=>$amountPaid], $orderId);
            return ['success'=>true,'change'=>round($amountPaid - $totals['total'], 2)];
        } catch (Throwable $e) {
            error_log('[BillingService] '.$e->getMessage());
            return ['success'=>false,'error'=>'Payment failed. Please try again.'];
        }
    }
}
