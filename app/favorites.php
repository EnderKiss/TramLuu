<?php
header('Cache-Control: private, no-store');
if ($_SERVER['REQUEST_METHOD']==='POST' || isset($_GET['sync'])) {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        $id = filter_var($_POST['game_id'] ?? null,FILTER_VALIDATE_INT);
        $save = $_POST['save'] ?? null;
        if (!$id || $id<1 || !in_array($save,['0','1'],true)) {
            http_response_code(422);
            exit('{"error":"Yêu cầu không hợp lệ."}');
        }
        if ($save && !one('SELECT id FROM games WHERE id=? AND active=1',[$id])) {
            http_response_code(404);
            exit('{"error":"Game này không còn trong kho."}');
        }
        if (!isset($_SESSION['customer'])) {
            if ($save) $_SESSION['pending_favorite'] = $id;
            http_response_code(401);
            exit(json_encode(['login'=>'/login?next=favorites'.($save ? '&game='.$id : '')]));
        }
        $customerId = $_SESSION['customer']['id'];
        if ($save) saveFavorite($customerId,$id);
        else run('DELETE FROM favorites WHERE customer_id=? AND game_id=?',[$customerId,$id]);
    }
    if (!isset($_SESSION['customer'])) {
        http_response_code(401);
        exit('[]');
    }
    echo json_encode(favoriteIds());
    exit;
}
if (!isset($_SESSION['customer'])) redirect('/login?next=favorites');
$title = 'Game yêu thích';
$games = [];
if ($favoriteIds) {
    $marks = implode(',',array_fill(0,count($favoriteIds),'?'));
    $unit = UNIT_PRICE_SQL;
    $games = rows("SELECT g.id,g.name,g.image,g.slug, SUM(v.stock) stock,
        g.sale_percent,MIN(v.price) original_min,MAX(v.price) original_max,MIN($unit) min_price,MAX($unit) max_price,
        GROUP_CONCAT(DISTINCT v.platform ORDER BY FIELD(v.platform,'switch','ps4','ps5')) platforms
        FROM games g JOIN variants v ON v.game_id=g.id
        WHERE g.active=1 AND g.id IN ($marks) GROUP BY g.id,g.name,g.image,g.slug,g.sale_percent
        ORDER BY FIELD(g.id,$marks)",[...$favoriteIds,...$favoriteIds]);
}
$labels = static fn(array $game) => array_map('platformName',explode(',',$game['platforms']));
?>
<section class="page wishlist">
    <header class="wish-hero">
        <a href="/">Trang chủ</a> <span>/</span> <a href="/shop">Kho game</a>
        <h1>Game yêu thích <small data-fav-count><?= count($games) ?></small></h1>

    </header>
    <div class="wish-empty" <?= $games?'hidden':'' ?>>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= HEART_PATH ?>"/></svg>
        <h2>Bạn chưa lưu game nào</h2>
        <p>Nhấn vào trái tim trên bìa game để lưu vào đây.</p>
        <a href="/shop">Khám phá kho game →</a>
    </div>
    <?php require __DIR__.'/game-grid.php'; ?>
</section>
