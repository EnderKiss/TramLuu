<?php
$game = one('SELECT * FROM games WHERE slug = ? AND active = 1', [substr($path, 9)]);
if (!$game) {
    http_response_code(404);
    $title = 'Không tìm thấy game';
    echo '<section class="page"><h1>Không tìm thấy game</h1><a href="/">Về trang chủ</a></section>';
    return;
}
$title = $game['name'];
$url = '/product/' . rawurlencode($game['slug']);
$id = $game['id'];
$variants = rows('SELECT v.id,v.platform,v.quality,v.stock,v.price original_price,'.UNIT_PRICE_SQL.' price FROM variants v JOIN games g ON g.id=v.game_id WHERE game_id = ? ORDER BY platform, v.id', [$id]);

// Eligibility is per game, regardless of console or disc condition.
$purchaseSql = "SELECT 1 FROM orders o
    JOIN order_items i ON i.order_id=o.id
    JOIN variants v ON v.id=i.variant_id
    WHERE o.customer_id=? AND o.status='completed' AND v.game_id=?";
$customerId = $_SESSION['customer']['id'] ?? null;
$purchaseArgs = [$customerId, $id];
$myReview = $customerId ? one('SELECT rating,body,approved,revision FROM reviews
    WHERE customer_id=? AND game_id=?', $purchaseArgs) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $field = static fn($key) => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    if ($field('action') === 'review') {
        if (!isset($_SESSION['customer'])) redirect('/login?next=review&game='.(int)$id);
        $author = $_SESSION['customer']['name'];
        $email = $_SESSION['customer']['email'];
        $body = $field('body');
        $rating = filter_var($field('rating'), FILTER_VALIDATE_INT);
        $revision = $field('revision') ?: '0';
        $stale = 'Đánh giá đã thay đổi. Hãy kiểm tra bản mới nhất bên dưới.';
        $missingOrder = 'Bạn cần có đơn hàng đã hoàn thành chứa game này để gửi đánh giá.';
        if ($revision !== (string)($myReview['revision'] ?? 0)) {
            $message = $stale;
        } elseif ($rating < 1 || $rating > 5 ||
            $body === '' || mb_strlen($body) > 3000) {
            $message = 'Vui lòng kiểm tra số sao và nội dung đánh giá.';
        } elseif ($myReview) {
            if ($body === $myReview['body'] && $rating === (int)$myReview['rating']) {
                $message = 'Bạn chưa thay đổi nội dung hoặc số sao.';
            } else {
                $updated = run("UPDATE reviews SET rating=?,body=?,author=?,email=?,approved=0,updated_at=NOW(),revision=revision+1
                    WHERE customer_id=? AND game_id=? AND revision=? AND EXISTS ($purchaseSql)",
                    [$rating,$body,$author,$email,$customerId,$id,$revision,...$purchaseArgs]);
                $message = $updated ? 'Đã cập nhật đánh giá. Bản sửa đang chờ duyệt.'
                    : (one($purchaseSql.' LIMIT 1',$purchaseArgs) ? $stale : $missingOrder);
            }
        } else {
            try {
                $inserted = run("INSERT INTO reviews (customer_id,game_id,author,email,rating,body)
                    SELECT ?,?,?,?,?,? WHERE EXISTS ($purchaseSql)",
                    [$customerId,$id,$author,$email,$rating,$body,...$purchaseArgs]);
                $message = $inserted ? 'Cảm ơn bạn! Đánh giá của bạn đang chờ duyệt.' : $missingOrder;
            } catch (PDOException $ex) {
                if (($ex->errorInfo[1] ?? null) !== 1062) throw $ex;
                $message = $stale;
            }
        }
        $_SESSION['reviewNotice'] = ['game'=>$id,'message'=>$message];
        redirect($url . '#reviews');
    }
    $variantId = filter_var($field('variant_id'), FILTER_VALIDATE_INT);
    $qty = filter_var($field('quantity'), FILTER_VALIDATE_INT);
    $variant = array_column($variants, null, 'id')[$variantId] ?? null;
    $inCart = $_SESSION['cart'][$variantId] ?? 0;
    if ($field('action') !== 'add' || !$variant || $qty < 1) {
        flash('Vui lòng chọn phiên bản và số lượng hợp lệ.');
    } elseif ($qty > $variant['stock'] - $inCart) {
        flash('Không đủ hàng cho số lượng đã chọn. Trong giỏ đã có ' . $inCart . ' đĩa phiên bản này.');
    } else {
        $_SESSION['cart'][$variantId] = $inCart + $qty;
        if (isset($_SESSION['selected'])) $_SESSION['selected'][$variantId] = true;
        flash('Đã thêm ' . $qty . ' đĩa ' . $title . ' vào giỏ hàng.');
    }
    if ($variant) $url .= '?may='.rawurlencode($variant['platform']);
    redirect($url);
}

$genres = rows('SELECT g.name, g.slug FROM genres g JOIN game_genres gg ON gg.genre_id = g.id
                WHERE gg.game_id = ? ORDER BY g.name', [$id]);
$canReview = isset($_SESSION['customer']) && one($purchaseSql.' LIMIT 1', $purchaseArgs);
$reviews = rows('SELECT author, rating, body, created_at, updated_at FROM reviews
                 WHERE game_id = ? AND approved = 1 ORDER BY created_at DESC, id DESC', [$id]);
$related = rows('SELECT g.id, g.slug, g.name, g.image, g.sale_percent, MIN(v.price) original_min, MAX(v.price) original_max,
                        MIN('.UNIT_PRICE_SQL.') AS min_price, MAX('.UNIT_PRICE_SQL.') AS max_price, 1 AS stock,
                        GROUP_CONCAT(DISTINCT v.platform ORDER BY v.platform) AS platforms,
                        COUNT(DISTINCT shared.genre_id) AS matches_count
                 FROM games g JOIN variants v ON v.game_id = g.id AND v.stock > 0
                 LEFT JOIN game_genres gg ON gg.game_id = g.id
                 LEFT JOIN game_genres shared ON shared.genre_id = gg.genre_id AND shared.game_id = ?
                 WHERE g.active = 1 AND g.id <> ?
                 GROUP BY g.id, g.slug, g.name, g.image,g.sale_percent ORDER BY matches_count DESC, g.id LIMIT 4', [$id, $id]);
require_once __DIR__.'/genre-icon.php';
$qualities = array_unique(array_column($variants, 'quality'));
$wide = preg_replace('/\.[^.]+$/','-wide.jpg',$game['image']);
$hasWide = preg_match('~^/art/[a-z0-9-]+-wide\.jpg$~i',$wide) && is_file(__DIR__.'/../public'.$wide);
$gameplay = (require __DIR__ . '/gameplay.php')[$game['slug']] ?? '';
?>
<section class="page tl-detail">
    <nav class="crumbs" aria-label="Đường dẫn"><a href="/">Trang chủ</a> / <a href="/shop">Kho game</a> / <span><?= e($title) ?></span></nav>
    <div class="product">
        <div class="images">
            <img class="tl-backdrop <?= $hasWide?'key-art':'' ?>" src="<?= e($hasWide?$wide:$game['image']) ?>" alt="">
            <?php favoriteButton($game,$favoriteIds); ?>
            <button type="button" class="zoom-cover" aria-label="Phóng to bìa game" aria-haspopup="dialog">
                <img class="tl-cover" src="<?= e($game['image']) ?>" alt="Bìa game <?= e($title) ?>" fetchpriority="high">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="M15 15l6 6M7 10h6M10 7v6"/></svg>
            </button>
        </div>
        <dialog class="cover-preview" aria-label="Ảnh bìa <?= e($title) ?>">
            <form method="dialog"><button aria-label="Đóng ảnh">×</button></form>
            <img src="<?= e($game['image']) ?>" alt="Bìa game <?= e($title) ?>">
        </dialog>
        <div class="product-info">
            <div class="genres">
                <?php foreach ($genres as $genre): ?>
                    <a href="/product-tag/<?= rawurlencode($genre['slug']) ?>"><?= genreIcon($genre['slug']) ?><?= e($genre['name']) ?></a>
                <?php endforeach ?>
            </div>
            <h1><?= e($title) ?></h1>
            <?php if ($reviews): ?>
                <a href="#reviews">★ <?= number_format(array_sum(array_column($reviews, 'rating')) / count($reviews), 1, ',', '') ?> / 5 (<?= count($reviews) ?> đánh giá)</a>
            <?php endif ?>
            <div class="intro">
                <?php if (trim($game['description'] ?? '') !== ''): ?>
                    <p><?= nl2br(e($game['description'])) ?></p>
                <?php endif ?>
            </div>
            <?php require __DIR__.'/product-buy.php'; ?>
        </div>
    </div>
    <nav class="tl-tabs" aria-label="Chi tiết game">
        <a href="#additional-information">Thông tin đĩa</a>
        <a href="#reviews">Đánh giá (<?= count($reviews) ?>)</a>
    </nav>
    <section id="additional-information">
        <?php if ($gameplay): ?>
            <div><h2>Lối chơi</h2><p><?= e($gameplay) ?></p></div>
        <?php endif ?>
        <table><tbody>
            <tr><th>Mã sản phẩm</th><td><?= e($game['sku']) ?></td></tr>
            <tr><th>Hệ máy</th><td><?= e(implode(', ', array_map('platformName', $systems))) ?></td></tr>
            <tr><th>Tình trạng</th><td><?= e(implode(' · ', $qualities)) ?></td></tr>
        </tbody></table>
    </section>
    <?php require __DIR__.'/product-reviews.php'; ?>
    <?php if ($related): ?>
    <section class="shelf">
        <div class="shelf-heading"><h2>Game tương tự</h2><a href="/shop">Xem kho game ↗</a></div>
        <?php
        $games = $related;
        $system = $chosen;
        $labels = static fn(array $item) => array_map('platformName',explode(',',$item['platforms']));
        require __DIR__.'/game-grid.php';
        ?>
    </section>
    <?php endif ?>
</section>
<script src="/product.js?v=<?= filemtime(__DIR__.'/../public/product.js') ?>"></script>
