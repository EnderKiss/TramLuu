<?php
$qrDemo = $order['payment_method'] === 'qr_demo';
$received = $order['status'] === 'processing';
$finished = $order['status'] === 'completed';
$statusLabel = $statuses[$order['status']] ?? $order['status'];
$created = strtotime($order['created_at']);
?>
<section class="page basket checkout receipt">
    <header class="basket-hero">
        <div><a href="/">Trang chủ</a><span aria-hidden="true">/</span><a href="/shop">Kho game</a></div>
        <h1>
            <?php if ($received || $finished): ?>
                <svg viewBox="0 0 32 32" aria-hidden="true"><circle cx="16" cy="16" r="16"/><path d="m9 16 5 5 9-10"/></svg>
            <?php endif ?>
            <?= match ($order['status']) {
                'qr_wait'=>'Chuyển khoản QR', 'qr_review'=>'Chờ đối soát', 'processing'=>'Đặt hàng thành công',
                'completed'=>'Đơn hàng đã hoàn thành', default=>'Chi tiết đơn hàng'
            } ?>
        </h1>
        <?php if ($received): ?><p>Cảm ơn bạn! Trạm Lưu đã nhận đơn hàng của bạn.</p><?php endif ?>
    </header>
    <div class="basket-layout">
        <div class="basket-items">
            <section>
                <div class="receipt-id">
                    <h2>Đơn hàng #<?= (int)$order['id'] ?></h2>
                    <span data-state="<?= e($order['status']) ?>" class="<?= $received || $finished ? 'receipt-ok' : '' ?>"><?= e($statusLabel) ?></span>
                </div>
                <time datetime="<?= date('c',$created) ?>">Đặt lúc <?= date('H:i · d/m/Y',$created) ?></time>
                <?php $progressStatus = $order['status']; require __DIR__.'/order-steps.php'; ?>
                <?php if ($order['status'] === 'shipping'): ?>
                    <p>Đơn hàng đã được giao cho đơn vị vận chuyển. Bạn không thể hủy trực tuyến ở bước này.</p>
                <?php endif ?>
            </section>
            <?php if ($qrDemo) require __DIR__.'/receipt-qr.php'; ?>
            <section>
                <h2><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>Thông tin giao hàng</h2>
                <dl class="receipt-contact">
                    <div><dt>Người nhận</dt><dd><?= e($order['customer']) ?></dd></div>
                    <div><dt>Số điện thoại</dt><dd><?= e($order['phone']) ?></dd></div>
                    <div><dt>Email</dt><dd><?= e($order['email']) ?></dd></div>
                    <div><dt>Địa chỉ</dt><dd><?= e($order['address']) ?></dd></div>
                    <?php if (trim((string)$order['note']) !== ''): ?>
                    <div><dt>Ghi chú</dt><dd><?= nl2br(e($order['note'])) ?></dd></div>
                    <?php endif ?>
                </dl>
            </section>
            <?php if (canCancelOrder($order)): ?>
            <details class="cancel-order" id="cancel" <?= isset($_GET['cancel'])?'open':'' ?>>
                <summary>Hủy đơn hàng</summary>
                <form method="post" action="<?= e($path.'?key='.$key) ?>">
                    <?= csrf() ?>
                    <input type="hidden" name="previous" value="<?= e($order['status']) ?>">
                    <p>Bạn muốn hủy toàn bộ đơn <strong>#<?= (int)$order['id'] ?></strong>? Sau khi hủy, bạn cần đặt lại nếu vẫn muốn mua.</p>
                    <button name="action" value="cancel_order">Xác nhận hủy đơn</button>
                    <a href="<?= e($path.'?key='.$key) ?>">Giữ đơn hàng</a>
                </form>
            </details>
            <?php endif ?>
            <section class="receipt-links">
                <a href="/shop">Tiếp tục mua hàng <span aria-hidden="true">→</span></a>
                <?php if ($order['customer_id'] !== null): ?>
                    <a href="/my-account#orders">Đơn hàng của tôi</a>
                <?php else: ?>
                    <p>Giữ riêng liên kết này để xem lại đơn hàng.<?php if (in_array('cancelled',nextOrderStates($order['status']),true)): ?> Bạn chỉ có thể hủy trong phiên trình duyệt đã đặt đơn.<?php endif ?></p>
                <?php endif ?>
            </section>
        </div>
        <aside class="basket-summary">
            <div class="checkout-heading"><h2>Đơn hàng của bạn</h2><b><?= (int)array_sum(array_column($items,'quantity')) ?> đĩa</b></div>
            <?php require __DIR__.'/checkout-items.php'; ?>
            <?php if (!in_array($order['status'],['cancelled','failed','refunded'],true)): ?>
            <div class="checkout-method">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M5 12h1m12 0h1"/></svg>
                <?= $qrDemo ? 'Chuyển khoản QR · Mô phỏng' : 'Thanh toán khi nhận hàng' ?>
            </div>
            <?php endif ?>
        </aside>
    </div>
</section>
