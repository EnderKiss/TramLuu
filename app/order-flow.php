<?php
const ORDER_STEPS = ['processing','confirmed','shipping','completed'];
const ORDER_RESERVED = ['qr_wait','qr_review','processing','confirmed','shipping','completed','on-hold'];

function nextOrderStates(string $status): array {
    return match ($status) {
        'qr_wait' => ['cancelled'],
        'qr_review' => ['confirmed','qr_wait','cancelled'],
        'pending' => ['processing','cancelled','failed'],
        'processing' => ['confirmed','on-hold','cancelled'],
        'on-hold' => ['confirmed','cancelled'],
        'confirmed' => ['shipping','on-hold','cancelled'],
        'shipping' => ['completed','failed'],
        'completed' => ['refunded'],
        default => []
    };
}

function canCancelOrder(array $order): bool {
    return ownsOrder($order) && in_array('cancelled',nextOrderStates($order['status']),true);
}

function ownsOrder(array $order): bool {
    if ($order['customer_id'] !== null) {
        return (int)$order['customer_id'] === (int)($_SESSION['customer']['id'] ?? 0);
    }
    return isset($_SESSION['guest_orders'][$order['id']]);
}

// Both callers own the transaction. Read the latest status under lock before touching stock.
function changeOrderStatus(int $id,string $previous,string $next,?string $customerKey=null): void {
    if (!db()->inTransaction()) throw new LogicException('Cần giao dịch khi cập nhật đơn.');
    if ($customerKey === null && empty($_SESSION['tl_admin'])) throw new DomainException('Bạn không có quyền cập nhật đơn.');
    $order = one('SELECT id,customer_id,token,status,payment_method,qr_paid_at FROM orders WHERE id=? FOR UPDATE',[$id]);
    if (!$order || ($customerKey !== null && ($next !== 'cancelled'
        || !hash_equals($order['token'],$customerKey) || !canCancelOrder($order)))) {
        throw new DomainException('Không thể hủy đơn này. Vui lòng kiểm tra trạng thái và tài khoản đặt hàng.');
    }
    if ($previous !== $order['status']) {
        throw new DomainException('Đơn hàng vừa thay đổi. Hãy kiểm tra lại trạng thái trước khi tiếp tục.');
    }
    if (!in_array($next,nextOrderStates($previous),true)) {
        throw new DomainException('Không thể chuyển đơn hàng sang trạng thái này.');
    }
    if ($order['payment_method']==='qr_demo' && !$order['qr_paid_at'] && $next !== 'cancelled') {
        if ($previous !== 'qr_review' || !in_array($next,['confirmed','qr_wait'],true)) {
            throw new DomainException('Cần xác nhận khoản chuyển trước khi xử lý đơn.');
        }
        if ($next === 'confirmed') run('UPDATE orders SET qr_paid_at=NOW() WHERE id=?',[$id]);
    }
    $delta = (int)in_array($previous,ORDER_RESERVED,true) - (int)in_array($next,ORDER_RESERVED,true);
    if ($delta) {
        $items = rows('SELECT variant_id,quantity FROM order_items WHERE order_id=? ORDER BY variant_id',[$id]);
        if (!$items) throw new DomainException('Đơn không có sản phẩm để cập nhật tồn kho.');
        foreach ($items as $item) {
            $change = $delta * (int)$item['quantity'];
            if (run('UPDATE variants SET stock=stock+? WHERE id=? AND stock>=?',
                [$change,$item['variant_id'],max(0,-$change)]) !== 1) {
                throw new DomainException('Không thể cập nhật tồn kho. Đơn hàng và số lượng trong kho vẫn giữ nguyên.');
            }
        }
    }
    run('UPDATE orders SET status=? WHERE id=?',[$next,$id]);
}

function qrPaymentLabel(array $order): string {
    if (in_array($order['status'],['cancelled','failed','refunded'],true)) {
        return $order['qr_paid_at'] ? 'Đã hoàn tiền mô phỏng' : 'Giao dịch đã đóng';
    }
    if ($order['qr_paid_at']) return 'Đã xác nhận thanh toán mô phỏng lúc '.date('H:i · d/m/Y',strtotime($order['qr_paid_at']));
    return $order['status']==='qr_review' ? 'Khách đã báo chuyển khoản, chờ cửa hàng xác nhận.' : 'Chờ khách chuyển khoản mô phỏng.';
}
