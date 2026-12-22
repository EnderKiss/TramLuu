<?php
header('Cache-Control: private, no-store');
$monthly = ($_GET['view'] ?? '') === 'month';
$today = new DateTimeImmutable('today');
$nowYear = (int)$today->format('Y');
$firstYear = (int)one('SELECT YEAR(MIN(created_at)) y FROM orders')['y'] ?: $nowYear;
$firstYear = min($nowYear,$firstYear);
$year = filter_var($_GET['year'] ?? '',FILTER_VALIDATE_INT);
if ($year<$firstYear || $year>$nowYear) $year = $nowYear;
$month = filter_var($_GET['month'] ?? '',FILTER_VALIDATE_INT);
if ($month<1 || $month>12) $month = (int)$today->format('n');
$start = $today->setDate($year,$monthly ? 1 : $month,1);
$end = $start->modify($monthly ? '+1 year' : '+1 month');
$period = $monthly ? "Năm $year" : 'Tháng '.$start->format('m/Y');
$unit = $monthly ? 'MONTH' : 'DAY';
$range = [$start->format('Y-m-d'),$end->format('Y-m-d')];
$where = "o.status='completed' AND o.created_at>=? AND o.created_at<?";
// Aggregate orders separately so a multi-line order contributes its total only once.
$ordersByPeriod = array_column(rows("SELECT $unit(o.created_at) bucket, COUNT(*) orders,
    SUM(o.total) revenue, SUM(o.shipping) fees, SUM(o.discount) discounts
    FROM orders o WHERE $where GROUP BY bucket",$range),null,'bucket');
$discs = array_column(rows("SELECT $unit(o.created_at) bucket, SUM(i.quantity) units
    FROM orders o JOIN order_items i ON o.id=i.order_id WHERE $where GROUP BY bucket",$range),'units','bucket');
$ranking = rows("SELECT g.id, COALESCE(g.name,MIN(i.name)) name,g.image,SUM(i.quantity) units,
    COUNT(DISTINCT o.id) orders, GROUP_CONCAT(DISTINCT i.platform ORDER BY i.platform) systems
    FROM orders o JOIN order_items i ON i.order_id=o.id
    LEFT JOIN variants v ON v.id=i.variant_id LEFT JOIN games g ON g.id=v.game_id
    WHERE $where GROUP BY g.id,g.name,g.image,IF(g.id IS NULL,i.name,NULL)
    ORDER BY units DESC,orders DESC,name ASC,g.id ASC LIMIT 10",$range);
$series = [];
for ($i=1,$length=$monthly ? 12 : (int)$start->format('t'); $i<=$length; $i++) {
    $row = $ordersByPeriod[$i] ?? [];
    $series[] = [
        'label'=>$monthly ? "Tháng $i/$year" : sprintf('%02d/%02d/%d',$i,$month,$year),
        'revenue'=>(int)($row['revenue'] ?? 0),
        'orders'=>(int)($row['orders'] ?? 0),
        'units'=>(int)($discs[$i] ?? 0)
    ];
}
$revenue = array_sum(array_column($series,'revenue'));
$orderCount = array_sum(array_column($series,'orders'));
$units = array_sum($discs);
$fees = array_sum(array_column($ordersByPeriod,'fees'));
$discounts = array_sum(array_column($ordersByPeriod,'discounts'));
$peak = max(1,max(array_column($series,'revenue')));
$fmt = static fn($n)=>number_format($n,0,',','.');
$reportUrl = static fn($view,$m)=>'/admin/sales?'.http_build_query(['view'=>$view,'month'=>$m,'year'=>$year]);
?>
<section class="sales" id="sales-report" aria-label="Báo cáo bán hàng">
    <form method="get" action="/admin/sales" class="sales-filters">
        <div class="sales-switch">
            <?php foreach (['day'=>'Theo ngày','month'=>'Theo tháng'] as $view=>$label): ?>
                <a href="<?= e($reportUrl($view,$month)) ?>" <?= ($view==='month')===$monthly?'aria-current="page"':'' ?>><?= $label ?></a>
            <?php endforeach ?>
        </div>
        <input type="hidden" name="view" value="<?= $monthly?'month':'day' ?>">
        <?php if (!$monthly): ?>
        <select name="month" aria-label="Chọn tháng">
            <?php for ($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $month===$m?'selected':'' ?>>Tháng <?= $m ?></option><?php endfor ?>
        </select>
        <?php else: ?><input type="hidden" name="month" value="<?= $month ?>"><?php endif ?>
        <select name="year" aria-label="Chọn năm">
            <?php for ($y=$nowYear;$y>=$firstYear;$y--): ?><option <?= $year===$y?'selected':'' ?>><?= $y ?></option><?php endfor ?>
        </select>
        <button>Xem báo cáo</button>
    </form>
    <div class="sales-numbers">
        <?php foreach ([
            ['Doanh thu',money($revenue),'sales'],
            ['Đơn hoàn thành',$fmt($orderCount),'orders'],
            ['Đĩa đã bán',$fmt($units),'products'],
            ['Trung bình mỗi đơn',$orderCount?money(round($revenue/$orderCount)):'—','coupons']
        ] as [$label,$value,$icon]): ?>
            <div class="ad-card"><svg aria-hidden="true"><use href="#<?= $icon ?>"/></svg><?= $label ?><strong><?= $value ?></strong></div>
        <?php endforeach ?>
    </div>
    <div class="sales-grid">
        <div class="ad-card sales-chart">
            <div class="sales-title">
                <h2><?= e($period) ?></h2>
                <select aria-label="Chỉ số biểu đồ" data-metric hidden>
                    <option value="revenue">Doanh thu (₫)</option>
                    <option value="orders">Số đơn</option>
                    <option value="units">Số đĩa</option>
                </select>
            </div>
            <p>Chỉ tính đơn đã hoàn thành, theo ngày đặt hàng.</p>
            <?php if ($orderCount): ?>
            <div class="sales-readout" aria-live="polite"></div>
            <div class="plot">
                <div class="axis" aria-hidden="true"></div>
                <div class="bars" data-monthly="<?= (int)$monthly ?>">
                    <?php foreach ($series as $i=>$point):
                        $tip = $point['label'].' · '.money($point['revenue']).' · '.$point['orders'].' đơn · '.$point['units'].' đĩa'; ?>
                        <button type="button" aria-label="<?= e($tip) ?>" title="<?= e($tip) ?>"
                            data-point="<?= e(json_encode($point,JSON_UNESCAPED_UNICODE)) ?>">
                            <i style="height:<?= 100*$point['revenue']/$peak ?>%"></i>
                            <span><?= $monthly?'T':'' ?><?= $i+1 ?></span>
                        </button>
                    <?php endforeach ?>
                </div>
            </div>
            <details class="sales-table">
                <summary>Xem số liệu từng <?= $monthly?'tháng':'ngày' ?></summary>
                <table>
                    <thead><tr><th><?= $monthly?'Tháng':'Ngày' ?></th><th>Đơn</th><th>Đĩa</th><th>Doanh thu</th></tr></thead>
                    <tbody>
                    <?php foreach ($series as $i=>$point): ?>
                        <tr><td><?php if ($monthly): ?><a href="<?= e($reportUrl('day',$i+1)) ?>">T<?= $i+1 ?> ↗</a><?php else: ?><?= substr($point['label'],0,5) ?><?php endif ?></td>
                        <td><?= $point['orders'] ?></td><td><?= $point['units'] ?></td><td><?= money($point['revenue']) ?></td></tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </details>
            <?php else: ?><div class="sales-empty">Chưa có đơn hoàn thành trong kỳ này.</div><?php endif ?>
            <dl class="sales-breakdown">
                <div><dt>Tiền game sau giảm trực tiếp</dt><dd><?= money($revenue-$fees+$discounts) ?></dd></div>
                <div><dt>Mã giảm giá</dt><dd><?= $discounts?'−':'' ?><?= money($discounts) ?></dd></div>
                <div><dt>Phí giao hàng</dt><dd><?= money($fees) ?></dd></div>
                <div><dt>Doanh thu</dt><dd><?= money($revenue) ?></dd></div>
            </dl>
        </div>
        <section class="ad-card sales-ranking">
            <h2>Game bán chạy</h2>
            <p>Top 10 theo số đĩa bán ra · <?= e($period) ?></p>
            <?php if (!$ranking): ?><p class="sales-empty">Chưa có game bán ra.</p><?php endif ?>
            <?php foreach ($ranking as $i=>$game): ?>
                <div class="rank-game">
                    <b><?= $i+1 ?></b>
                    <?php if ($game['image']): ?><img src="<?= e($game['image']) ?>" alt=""><?php else: ?><span>—</span><?php endif ?>
                    <div>
                        <?php if ($game['id']): ?><a href="/admin/product?id=<?= (int)$game['id'] ?>"><?= e($game['name']) ?></a><?php else: ?><?= e($game['name']) ?><?php endif ?>
                        <small><?= e(implode(' · ',array_map('platformName',explode(',',$game['systems'])))) ?></small>
                    </div>
                    <div><strong><?= $fmt($game['units']) ?> đĩa</strong><small><?= $fmt($game['orders']) ?> đơn</small></div>
                </div>
            <?php endforeach ?>
        </section>
    </div>
</section>
