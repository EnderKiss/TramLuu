<?php
(static function () {
    $get = static fn($key) => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
    $systems = ['ps5','ps4','switch'];
    $stocks = ['low'=>'Có biến thể còn ≤ 2', 'out'=>'Có biến thể hết hàng'];
    $q = $get('q');
    $platform = in_array($get('platform'), $systems, true) ? $get('platform') : '';
    $stock = isset($stocks[$get('stock')]) ? $get('stock') : '';
    $where = [];
    $args = [];
    if ($q !== '') {
        $where[] = '(LOCATE(?,g.name)>0 OR LOCATE(?,g.sku)>0)';
        $args = [$q,$q];
    }
    if ($platform !== '') {
        $where[] = 'v.platform=?';
        $args[] = $platform;
    }
    if ($stock !== '') $where[] = $stock === 'low' ? 'v.stock<=2' : 'v.stock=0';
    $from = ' FROM games g LEFT JOIN variants v ON v.game_id=g.id';
    if ($where) $from .= ' WHERE '.implode(' AND ', $where);
    $total = (int)one('SELECT COUNT(DISTINCT g.id) n'.$from, $args)['n'];
    $limit = 12;
    $pages = max(1, (int)ceil($total/$limit));
    $page = min($pages, max(1, (int)$get('page')));
    $offset = ($page-1)*$limit;
    $games = rows("SELECT g.id,g.name,g.image,g.sku,g.active,g.sale_percent,
        GROUP_CONCAT(DISTINCT v.platform ORDER BY v.platform) systems,
        SUM(v.stock) qty, MIN(v.stock) lowest
        $from GROUP BY g.id,g.name,g.image,g.sku,g.active,g.sale_percent ORDER BY g.id DESC LIMIT $limit OFFSET $offset", $args);
    $filters = array_filter(compact('q','platform','stock'), 'strlen');
?>
<section class="ad-products" aria-label="Danh sách sản phẩm">
    <form class="ap-search" method="get" action="/admin/products">
        <input type="search" name="q" aria-label="Tên game hoặc SKU" placeholder="Tìm tên game hoặc SKU" value="<?= e($q) ?>">
        <select name="platform" aria-label="Hệ máy">
            <option value="">Tất cả hệ máy</option>
            <?php foreach ($systems as $key): ?>
            <option value="<?= $key ?>" <?= $key === $platform ? 'selected' : '' ?>><?= e(platformName($key)) ?></option>
            <?php endforeach ?>
        </select>
        <select name="stock" aria-label="Tồn kho">
            <option value="">Mọi mức tồn kho</option>
            <?php foreach ($stocks as $key=>$label): ?>
            <option value="<?= $key ?>" <?= $key === $stock ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach ?>
        </select>
        <button>Tìm</button>
        <a href="/admin/products">Xóa lọc</a>
    </form>
    <p><?= $total ? ($offset+1).'–'.($offset+count($games))." / $total sản phẩm" : 'Không tìm thấy sản phẩm phù hợp.' ?>
        <?= $platform || $stock ? ' · Tồn kho chỉ tính các biến thể khớp bộ lọc.' : '' ?></p>
    <?php foreach ($games as $g): $edit = '/admin/product?id='.(int)$g['id']; ?>
    <div class="ap-item">
        <img src="<?= e($g['image']) ?>" alt="" loading="lazy">
        <div><a href="<?= $edit ?>"><?= e($g['name']) ?></a>
            <small><?= $g['sale_percent'] ? 'Giảm '.(int)$g['sale_percent'].'% · ' : '' ?><?= e($g['sku']) ?> · <?= $g['systems'] ? e(implode(' / ',array_map('platformName',explode(',',$g['systems'])))) : 'Chưa có biến thể' ?></small>
        </div>
        <div class="ap-stock">Còn <?= (int)$g['qty'] ?>
            <?php if ($g['lowest'] !== null && $g['lowest'] <= 2): ?>
            <small><?= $g['lowest'] == 0 ? 'Có biến thể hết hàng' : 'Có biến thể sắp hết' ?></small>
            <?php endif ?>
        </div>
        <small><?= $g['active'] ? 'Đang hiện' : 'Đã ẩn' ?></small>
        <form method="post" action="?<?= e(http_build_query($filters+['page'=>$page,'id'=>$g['id']])) ?>">
            <?= csrf() ?><a href="<?= $edit ?>">Sửa</a>
            <button name="active" value="<?= 1-$g['active'] ?>"><?= $g['active'] ? 'Ẩn' : 'Hiện' ?></button>
        </form>
    </div>
    <?php endforeach ?>
    <?php if ($pages > 1): ?>
    <div class="ap-pages" role="navigation" aria-label="Trang sản phẩm">
        <?php for ($n=1; $n <= $pages; $n++): ?>
        <a href="?<?= e(http_build_query($filters+['page'=>$n])) ?>" <?= $n === $page ? 'aria-current="page"' : '' ?>><?= $n ?></a>
        <?php endfor ?>
    </div>
    <?php endif ?>
</section>
<?php })(); ?>
