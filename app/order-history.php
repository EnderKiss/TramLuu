<?php
require_once __DIR__.'/order-flow.php';
$states = require __DIR__.'/order-states.php';
$stateCounts = array_column(rows('SELECT status,COUNT(*) n FROM orders WHERE customer_id=? GROUP BY status',
    [$account['id']]),'n','status');
$orderCount = array_sum($stateCounts);
$filter = $_GET['status'] ?? '';
if (!is_string($filter) || !isset($states[$filter],$stateCounts[$filter])) $filter = '';
$pageSize = 5;
$pages = max(1,(int)ceil(($stateCounts[$filter] ?? $orderCount)/$pageSize));
$page = min($pages,max(1,(int)filter_var($_GET['page'] ?? 1,FILTER_VALIDATE_INT)));
$offset = ($page-1)*$pageSize;
$orderUrl = static function(string $status='',int $number=1): string {
    $params = array_filter(['status'=>$status,'page'=>$number>1 ? $number : null]);
    return '/my-account'.($params ? '?'.http_build_query($params) : '').'#orders';
};
$history = $lines = [];
if ($orderCount) {
    $args = [$account['id']];
    if ($filter !== '') $args[] = $filter;
    $history = rows('SELECT id,token,total,status,created_at,payment_method FROM orders WHERE customer_id=?'
        .($filter !== '' ? ' AND status=?' : '')." ORDER BY id DESC LIMIT $pageSize OFFSET $offset",$args);
    if ($history) {
        $ids = array_column($history,'id');
        $marks = implode(',',array_fill(0,count($ids),'?'));
        foreach (rows("SELECT oi.order_id,oi.name,oi.platform,oi.quality,oi.quantity,g.image,
                g.id AS game_id,g.slug,g.active,r.id AS review_id
            FROM order_items oi LEFT JOIN variants v ON v.id=oi.variant_id
            LEFT JOIN games g ON g.id=v.game_id
            LEFT JOIN reviews r ON r.game_id=g.id AND r.customer_id=?
            WHERE oi.order_id IN ($marks) ORDER BY oi.id",[$account['id'],...$ids]) as $line) {
            $lines[$line['order_id']][] = $line;
        }
    }
}
?>
<section class="history" id="orders" data-count="<?= $orderCount ?>" aria-labelledby="orders-heading">
    <header class="history-head">
        <h2 id="orders-heading">Đơn hàng của tôi <span><?= $orderCount ?></span></h2>
        <?php if ($orderCount): ?>
        <nav aria-label="Lọc theo trạng thái đơn hàng">
            <?php foreach ([''=>'Tất cả'] + $states as $state=>$label):
                if ($state !== '' && !isset($stateCounts[$state])) continue; ?>
                <a href="<?= e($orderUrl($state)) ?>" <?= $state === $filter ? 'aria-current="page"' : '' ?>><?= e($label) ?><?= $state !== '' ? ' · '.(int)$stateCounts[$state] : '' ?></a>
            <?php endforeach ?>
        </nav>
        <?php endif ?>
    </header>
    <?php if (!$orderCount): ?>
    <div class="first-order">
        <div class="covers" aria-hidden="true">
            <?php foreach (['hollow','hades','tsushima'] as $art): ?>
                <img src="/art/<?= $art ?>.jpg" alt="">
            <?php endforeach ?>
        </div>
        <div>
            <h3>Bạn chưa có đơn hàng nào</h3>
            <p>Sau khi đặt game, bạn có thể theo dõi trạng thái đơn hàng tại đây.</p>
            <a href="/shop">Khám phá kho game <span aria-hidden="true">→</span></a>
        </div>
    </div>

    <?php endif ?>
    <?php foreach ($history as $item):
        $id = (int)$item['id'];
        $detail = '/checkout/order-received/'.$id.'?key='.$item['token'];
        $created = strtotime($item['created_at']);
        $games = $lines[$id] ?? [];
        $completed = $item['status'] === 'completed';
        $reviewLinks = [];
        $visibleGames = $completed ? $games : array_slice($games,0,2);
        $quantity = array_sum(array_column($games,'quantity'));
    ?>
    <article class="order-link">
        <div class="order-meta">
            <h3>Đơn hàng #<?= $id ?></h3>
            <time datetime="<?= date('c',$created) ?>"><?= date('H:i · d/m/Y',$created) ?><?= $item['payment_method']==='qr_demo'?' · QR mô phỏng':'' ?></time>
            <span data-state="<?= e($item['status']) ?>"><?= e($states[$item['status']] ?? $item['status']) ?></span>
        </div>
        <?php foreach ($visibleGames as $game): ?>
        <div class="order-game">
            <?php if ($game['image']): ?>
                <img src="<?= e($game['image']) ?>" alt="" loading="lazy">
            <?php else: ?>
                <span class="order-disc" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="3"/></svg></span>
            <?php endif ?>
            <div><strong><?= e($game['name']) ?></strong>
                <div><b><?= e(platformName($game['platform'])) ?></b> <?= e($game['quality']) ?></div>
            </div>
            <span class="order-qty">× <?= (int)$game['quantity'] ?></span>
            <?php if ($completed && $game['active'] && !isset($reviewLinks[$game['game_id']])):
                $reviewLinks[$game['game_id']] = true;
                $label = $game['review_id'] ? 'Chỉnh sửa đánh giá' : 'Đánh giá game'; ?>
                <a class="order-review<?= $game['review_id'] ? ' edit' : '' ?>"
                   href="/product/<?= rawurlencode($game['slug']) ?>#review-write"
                   aria-label="<?= e($label.' · '.$game['name']) ?>">
                    <svg aria-hidden="true" viewBox="0 0 24 24">
                        <?php if ($game['review_id']): ?>
                            <path d="M4 16 16 4l4 4L8 20H4zM13 7l4 4M12 20h8"/>
                        <?php else: ?>
                            <path d="m12 2 3 6.5 7 1-5 5 1.2 7-6.2-3.4-6.2 3.4 1.2-7-5-5 7-1z"/>
                        <?php endif ?>
                    </svg><?= $label ?>
                </a>
            <?php endif ?>
        </div>
        <?php endforeach ?>
        <?php if (!$completed && count($games)>2): ?><div class="order-more">+ <?= count($games)-2 ?> sản phẩm khác</div><?php endif ?>
        <div class="order-foot">
            <div>Tổng cộng<?= $quantity ? ' · '.$quantity.' đĩa' : '' ?> <strong><?= money($item['total']) ?></strong></div>
            <?php if (in_array('cancelled',nextOrderStates($item['status']),true)): ?>
                <a class="quick-cancel" href="<?= e($detail) ?>&amp;cancel=1#cancel">Hủy đơn</a>
            <?php endif ?>
            <a class="order-view" href="<?= e($detail) ?>"><span class="order-view-label"><?= $item['status']==='qr_wait'?'Xem mã QR':'Xem chi tiết' ?> <span aria-hidden="true">→</span></span></a>
        </div>
    </article>
    <?php endforeach ?>
    <?php if ($pages>1): ?>
    <nav class="order-pages" aria-label="Trang đơn hàng">
        <?php if ($page>1): ?><a href="<?= e($orderUrl($filter,$page-1)) ?>">← Trước</a><?php endif ?>
        <span>Trang <?= $page ?> / <?= $pages ?></span>
        <?php if ($page<$pages): ?><a href="<?= e($orderUrl($filter,$page+1)) ?>">Sau →</a><?php endif ?>
    </nav>
    <?php endif ?>
</section>
