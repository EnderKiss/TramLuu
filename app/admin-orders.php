<?php
$query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$filter = is_string($_GET['status'] ?? null) && isset($statuses[$_GET['status']]) ? $_GET['status'] : '';
$filters = array_filter(['q'=>$query, 'status'=>$filter], 'strlen');
$listUrl = '/admin/orders' . ($filters ? '?' . http_build_query($filters) : '');
$badge = static function ($status) use ($statuses) { ?>
    <span class="ao-status" data-status="<?= e($status) ?>"><?= e($statuses[$status] ?? 'Chưa xác định') ?></span>
<?php };
if (!$id):
    $where = $params = [];
    if ($query !== '') {
        $where[] = '(id = ? OR LOCATE(?, customer) > 0)';
        $params[] = preg_match('/^#?([0-9]+)$/D', $query, $match) ? $match[1] : null;
        $params[] = $query;
    }
    if ($filter !== '') {
        $where[] = 'status = ?';
        $params[] = $filter;
    }
    $orders = rows('SELECT id, customer, created_at, status, total, payment_method FROM orders'
        . ($where ? ' WHERE '.implode(' AND ', $where) : '') . ' ORDER BY id DESC', $params);
?>
<section class="ao">
    <form class="ad-card ao-controls" method="get" action="/admin/orders">
        <label>Tìm đơn hàng<input type="search" name="q" placeholder="Mã đơn hoặc tên khách" value="<?= e($query) ?>"></label>
        <label>Trạng thái<select name="status">
            <option value="">Tất cả trạng thái</option>
            <?php foreach ($statuses as $key=>$label): ?>
                <option value="<?= e($key) ?>" <?= $filter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach ?>
        </select></label>
        <button>Lọc đơn</button>
        <?php if ($filters): ?><a href="/admin/orders">Xóa bộ lọc</a><?php endif ?>
    </form>
    <div class="ad-card">
        <h2><?= count($orders) ?> đơn hàng</h2>
        <?php if (!$orders): ?><p><?= $filters ? 'Không tìm thấy đơn phù hợp.' : 'Chưa có đơn hàng.' ?></p>
        <?php else: ?>
            <div class="ao-row ao-head"><span>Mã đơn</span><span>Khách hàng</span><span>Ngày đặt</span><span>Trạng thái</span><span>Tổng tiền</span></div>
            <?php foreach ($orders as $o): ?>
                <a class="ao-row" href="/admin/orders?<?= e(http_build_query(['id'=>$o['id']] + $filters)) ?>">
                    <b>#<?= (int)$o['id'] ?></b><strong><?= e($o['customer']) ?><small><?= $o['payment_method']==='qr_demo'?'QR mô phỏng':'COD' ?></small></strong>
                    <span><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></span>
                    <?php $badge($o['status']) ?>
                    <strong><?= money($o['total']) ?></strong>
                </a>
            <?php endforeach ?>
        <?php endif ?>
    </div>
</section>
<?php else:
    $o = one('SELECT * FROM orders WHERE id=?', [$id]); ?>
<section class="ao">
    <a href="<?= e($listUrl) ?>">← Danh sách đơn hàng</a>
    <?php if (!$o): ?><p>Không tìm thấy đơn hàng.</p>
    <?php else: ?>
    <article class="ad-card">
        <div class="ao-pair"><h2>Đơn hàng #<?= (int)$id ?></h2><?php $badge($o['status']) ?></div>
        <small>Đặt lúc <?= date('H:i · d/m/Y', strtotime($o['created_at'])) ?></small>
        <?php $progressStatus = $o['status']; require __DIR__.'/order-steps.php'; ?>
        <?php if ($o['payment_method']==='qr_demo'): ?>
        <div class="ao-transfer">
            <strong>Chuyển khoản QR · Mô phỏng</strong>
            <div class="ao-pair"><span>TRAMLUU <?= (int)$id ?></span><b><?= money($o['total']) ?></b></div>
            <small><?= e(qrPaymentLabel($o)) ?></small>
        </div>
        <?php else: ?><p>Thanh toán khi nhận hàng (COD)</p><?php endif ?>
        <div class="ao-info">
            <div><small>Khách hàng</small><p><strong><?= e($o['customer']) ?></strong><br><?= e($o['phone']) ?><br><?= e($o['email']) ?></p>
                <?php if ($o['customer_id']): ?><a href="/admin/customers?id=<?= (int)$o['customer_id'] ?>">Xem hồ sơ khách hàng →</a><?php endif ?>
            </div>
            <div><small>Địa chỉ giao hàng</small><p><?= nl2br(e($o['address'])) ?></p>
                <?php if ($o['note'] !== ''): ?><small>Ghi chú</small><p><?= nl2br(e($o['note'])) ?></p><?php endif ?>
            </div>
        </div>
        <?php $subtotal = 0;
        foreach (rows('SELECT * FROM order_items WHERE order_id=? ORDER BY id', [$id]) as $item):
            $amount = $item['quantity'] * $item['price'];
            $subtotal += $amount; ?>
            <div class="ao-pair ao-item">
                <div><strong><?= e($item['name']) ?></strong><br>
                    <small><?= e(platformName($item['platform'])) ?> · <?= e($item['quality']) ?></small>
                    <div><?= (int)$item['quantity'] ?> × <?php if ($item['sale_percent']): ?><del><?= money($item['original_price']) ?></del> (−<?= (int)$item['sale_percent'] ?>%) <?php endif ?><?= money($item['price']) ?></div>
                </div>
                <b><?= money($amount) ?></b>
            </div>
        <?php endforeach ?>
        <div class="ao-totals">
            <div class="ao-pair">Tạm tính <span><?= money($subtotal) ?></span></div>
            <?php if ($o['coupon'] || $o['discount']): ?>
                <div class="ao-pair"><span>Ưu đãi <?= e($o['coupon']) ?></span><span>−<?= money($o['discount']) ?></span></div>
            <?php endif ?>
            <div class="ao-pair">Phí giao hàng <span><?= money($o['shipping']) ?></span></div>
            <strong class="ao-pair">Tổng cộng <span><?= money($o['total']) ?></span></strong>
        </div>
    </article>
    <?php $options = nextOrderStates($o['status']); if ($options): ?>
    <form class="ad-card" method="post">
        <?= csrf() ?><input type="hidden" name="previous" value="<?= e($o['status']) ?>">
        <div class="ao-controls">
            <label>Chuyển trạng thái<select required name="status">
                <option value="">Chọn bước tiếp theo</option>
                <?php foreach ($options as $key): ?>
                    <option value="<?= $key ?>"><?= e(match($key) {
                        'confirmed'=>$o['status']==='qr_review'?'Xác nhận đã nhận tiền mô phỏng và xác nhận đơn':$statuses[$key],
                        'qr_wait'=>'Chưa nhận được tiền · Yêu cầu thử lại',
                        'failed'=>$o['status']==='shipping'?'Giao thất bại, đã nhận lại hàng':'Thanh toán thất bại', 'refunded'=>'Đã hoàn tiền và nhận lại hàng',
                        default=>$statuses[$key]
                    }) ?></option>
                <?php endforeach ?>
            </select></label>
            <button>Cập nhật đơn hàng</button>
        </div>
        <small><?= e(match ($o['status']) {
            'qr_wait'=>'Đang giữ hàng cho khách. Chỉ xác nhận thanh toán sau khi khách báo chuyển.',
            'qr_review'=>'Đối chiếu nội dung và số tiền trước khi xác nhận. Đây là giao dịch mô phỏng.',
            'pending'=>'Xác nhận xử lý sẽ kiểm tra và trừ tồn kho.',
            'shipping'=>'Chỉ đánh dấu thất bại khi hàng đã trở về kho. Thao tác này sẽ cộng lại số đĩa.',
            'completed'=>'Chỉ xác nhận hoàn tiền khi đã nhận lại đĩa. Hệ thống sẽ hoàn kho và điều chỉnh doanh thu.',
            default=>'Đĩa đã được trừ khỏi kho. Hủy đơn sẽ hoàn lại số lượng từng phiên bản và không thể hoàn tác.'
        }) ?></small>
    </form>
    <?php endif ?>
    <?php endif ?>
</section>
<?php endif ?>
