<?php
$sales = one("SELECT SUM(CASE WHEN status='completed' THEN total ELSE 0 END) revenue,
    COUNT(CASE WHEN status='processing' THEN 1 END) processing FROM orders");
$count = (int)one('SELECT COUNT(*) n FROM games')['n'];
$waiting = (int)one('SELECT COUNT(*) n FROM reviews WHERE approved=0')['n'];
$recent = rows('SELECT id,created_at,status,total FROM orders ORDER BY created_at DESC,id DESC LIMIT 4');
$inventory = rows('SELECT platform,COUNT(DISTINCT game_id) n FROM variants GROUP BY platform ORDER BY n DESC');
$low = rows('SELECT g.id,g.image,g.name,v.platform,v.quality,v.stock FROM variants v JOIN games g ON g.id=v.game_id
    WHERE v.stock<=2 ORDER BY v.stock,g.name,v.platform LIMIT 5');
?>
<div class="stats">
<?php foreach ([
    ['sales','Tổng doanh thu ↗',money($sales['revenue']),'sales'],
    ['orders','Đơn chờ xác nhận',$sales['processing'],'orders?status=processing'],
    ['products','Game trong kho',$count,'products'],
    ['reviews','Đánh giá chờ duyệt',$waiting,'reviews']
] as [$icon,$label,$value,$url]): ?>
<a class="ad-card" href="/admin/<?= $url ?>"><svg aria-hidden="true"><use href="#<?= $icon ?>"/></svg><?= $label ?><strong><?= $value ?></strong></a>
<?php endforeach ?>
</div>
<div class="dash">
<section class="ad-card stock">
<h2>Sắp hết hàng <a href="/admin/products?stock=low">Xem tất cả ↗</a></h2>
<?php if (!$low): ?><p>Mọi phiên bản đều còn trên 2 bản.</p><?php endif ?>
<?php foreach ($low as $item): ?>
<a class="record" href="/admin/product?id=<?= $item['id'] ?>">
<img src="<?= e($item['image']) ?>" alt="">
<div><b><?= e($item['name']) ?></b><small><?= e(platformName($item['platform'])) ?> · <?= e($item['quality']) ?></small></div>
<span><?= $item['stock'] ? 'Còn '.$item['stock'] : 'Hết hàng' ?></span></a>
<?php endforeach ?>
</section>
<section class="ad-card">
<h2>Đơn mới nhất <a href="/admin/orders">Tất cả đơn ↗</a></h2>
<?php if (!$recent): ?><p>Chưa có đơn hàng.</p><?php endif ?>
<?php foreach ($recent as $o): ?>
<a class="record" href="/admin/orders?id=<?= $o['id'] ?>"><div><b>#<?= $o['id'] ?></b><small><?= e(date('d/m/Y · H:i',strtotime($o['created_at']))) ?></small></div>
<div><b><?= money($o['total']) ?></b><small><?= e($statuses[$o['status']] ?? 'Chưa xác định') ?></small></div></a>
<?php endforeach ?>
</section>
<section class="ad-card">
<h2>Game theo hệ máy</h2>
<?php foreach ($inventory as $system): ?>
<a class="system" href="/admin/products?platform=<?= e($system['platform']) ?>"><?= e(platformName($system['platform'])) ?><b><?= $system['n'] ?> game</b>
<meter min="0" max="<?= max(1,$count) ?>" value="<?= $system['n'] ?>" aria-label="<?= e(platformName($system['platform'])) ?>"></meter></a>
<?php endforeach ?>
</section>
</div>
