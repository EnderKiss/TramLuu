<?php
$reference = 'TRAMLUU '.(int)$order['id'];
$payload = "TRAM LUU - DEMO ONLY\nNO REAL PAYMENT\nAMOUNT: ".$total." VND\nREFERENCE: ".$reference;
?>
<section class="qr-payment">
    <h2>Thanh toán QR <span>Mô phỏng</span></h2>
    <?php if ($order['status']==='qr_wait'): ?>
        <div class="qr-content">
            <canvas width="240" height="240" data-payload="<?= e($payload) ?>" aria-label="Mã QR mô phỏng cho đơn <?= (int)$order['id'] ?>" hidden></canvas>
            <div>
                <div>Số tiền</div><strong><?= money($total) ?></strong>
                <div>Nội dung chuyển khoản</div><b><?= e($reference) ?></b>
                <p>Quét bằng camera để xem thông tin mẫu. Mã này không chuyển tiền thật.</p>
            </div>
        </div>
        <?php if (ownsOrder($order)): ?>
        <form method="post" action="<?= e($path.'?key='.$key) ?>">
            <?= csrf() ?>
            <button name="action" value="report_transfer">Mô phỏng đã chuyển khoản →</button>
        </form>
        <?php else: ?><p>Hãy quay lại phiên trình duyệt đã đặt hàng để báo chuyển khoản.</p><?php endif ?>
        <script defer src="/vendor/qrcode.js"></script>
        <script defer src="/payment-qr.js?v=<?= filemtime(__DIR__.'/../public/payment-qr.js') ?>"></script>
    <?php else: ?>
        <strong><?= e(qrPaymentLabel($order)) ?></strong>
        <?php if ($order['status']==='qr_review'): ?>
            <p><?= e($reference) ?> · <?= money($total) ?>. Không cần gửi lại.</p>
            <a href="<?= e($path.'?key='.$key) ?>">Kiểm tra trạng thái ↻</a>
        <?php endif ?>
    <?php endif ?>
</section>
