<?php
if (!function_exists('array_find')) {
    function array_find(array $items, callable $match): mixed {
        foreach ($items as $key=>$item) if ($match($item,$key)) return $item;
        return null;
    }
}
$title = 'Quản trị Trạm Lưu';
(function (string $path) {
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    $field = static fn($key) => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    $error = '';
    if (empty($_SESSION['tl_admin'])) redirect('/login');

    $statuses = require __DIR__.'/order-states.php';
    require_once __DIR__.'/order-flow.php';
    $types = [];
    foreach (['ps4','ps5','switch'] as $platform) {
        foreach (['Mới nguyên seal','Đã dùng, đủ hộp'] as $quality) {
            $types[] = [$platform, $quality];
        }
    }
    $art = [];
    foreach (($path === '/admin/product' ? glob(__DIR__.'/../public/art/*') : []) ?: [] as $file) {
        if (preg_match('/\.(jpg|jpeg|png|webp|avif)$/i', $file)) {
            $art['/art/'.basename($file)] = basename($file);
        }
    }

    $id = (int)($_GET['id'] ?? 0);
    $check = static function ($ok, $message = 'Dữ liệu không hợp lệ.') {
        if (!$ok) throw new DomainException($message);
    };
    if ($post) {
        $back = $path;
        if ($path === '/admin/products') {
            $keep = array_intersect_key($_GET, array_flip(['q','platform','stock','page']));
            if ($keep) $back .= '?'.http_build_query($keep);
        }
        $pdo = db();
        try {
            $pdo->beginTransaction();
            if ($path === '/admin/customers') {
                $lock = $field('lock');
                $check($id > 0 && (string)$id === ($_GET['id'] ?? '') && in_array($lock,['0','1'],true)
                    && ctype_digit($field('version')) && $field('confirmed') === '1');
                $check(run('UPDATE customers SET is_locked=?,auth_version=auth_version+1
                    WHERE id=? AND is_locked<>? AND auth_version=?',[$lock,$id,$lock,$field('version')]) === 1,
                    'Tài khoản vừa thay đổi hoặc không còn tồn tại. Vui lòng kiểm tra lại.');
                $back .= '?'.http_build_query(array_intersect_key($_GET,array_flip(['id','q','state','page','history'])));
                $notice = $lock ? 'Đã khóa tài khoản #'.$id.'.' : 'Đã mở khóa tài khoản #'.$id.'.';
            } elseif ($path === '/admin/orders') {
                $status = $field('status');
                changeOrderStatus($id,$field('previous'),$status);
                $notice = 'Đơn #'.$id.' · '.$statuses[$status].'.';
                $back .= '?'.http_build_query(['id'=>$id]+array_intersect_key($_GET,['q'=>1,'status'=>1]));
            } elseif ($path === '/admin/coupons') {
                $code = strtoupper($field('code'));
                $amount = (int)$field('amount');
                $percent = (int)($field('unit') === 'percent');
                $check(preg_match('/^[A-Z0-9_-]{1,40}$/D',$code) && ctype_digit($field('amount'))
                    && $amount>0 && $amount<=($percent ? 100 : 1000000000),'Kiểm tra mã và mức giảm.');
                run('INSERT INTO coupons(code,amount,percent_off,active) VALUES(?,?,?,?)
                     ON DUPLICATE KEY UPDATE amount=VALUES(amount),percent_off=VALUES(percent_off),active=VALUES(active)',
                     [$code,$amount,$percent,(int)isset($_POST['active'])]);
            } elseif ($path === '/admin/reviews') {
                $check(in_array($field('approved'), ['0','1'], true));
                $check(run('UPDATE reviews SET approved=? WHERE id=? AND revision=?',
                    [$field('approved'),$id,$field('revision')]) === 1,
                    'Đánh giá đã thay đổi. Vui lòng kiểm tra lại trước khi duyệt.');
            } elseif ($path === '/admin/products') {
                $check(in_array($field('active'), ['0','1'], true));
                run('UPDATE games SET active=? WHERE id=?', [$field('active'),$id]);
            } elseif (in_array($path, ['/admin/product','/admin/genres'], true)) {
                $name = $field('name');
                $slug = $field('slug');
                $check($name !== '' && preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D',$slug), 'Kiểm tra tên và đường dẫn.');
                if ($path === '/admin/genres') {
                    if ($id) run('UPDATE genres SET name=?,slug=? WHERE id=?', [$name,$slug,$id]);
                    else run('INSERT INTO genres(name,slug) VALUES(?,?)', [$name,$slug]);
                } else {
                    $check($field('sku') !== '' && isset($art[$field('image')]), 'Cần mã sản phẩm và ảnh bìa hợp lệ.');
                    $sale = $field('sale_percent');
                    $check(ctype_digit($sale) && (int)$sale <= 99, 'Mức giảm phải là số nguyên từ 0 đến 99%.');
                    $params = [(int)$sale,$name,$slug,$field('sku'),$field('description'),$field('image'),(int)isset($_POST['active'])];
                    if ($id) {
                        $check(one('SELECT id FROM games WHERE id=? FOR UPDATE', [$id]));
                        run('UPDATE games SET sale_percent=?,name=?,slug=?,sku=?,description=?,image=?,active=? WHERE id=?', [...$params,$id]);
                    } else {
                        run('INSERT INTO games(sale_percent,name,slug,sku,description,image,active) VALUES(?,?,?,?,?,?,?)', $params);
                        $id = (int)$pdo->lastInsertId();
                    }
                    $existing = rows('SELECT * FROM variants WHERE game_id=? ORDER BY id FOR UPDATE', [$id]);
                    $count = 0;
                    foreach ($types as $i => [$platform,$quality]) {
                        $price = $field("price$i");
                        $stock = $field("stock$i");
                        $variant = array_find($existing, fn($v) => $v['platform'] === $platform && $v['quality'] === $quality);
                        $check($field("old$i") === (string)($variant['stock'] ?? ''), 'Tồn kho vừa thay đổi. Hãy kiểm tra lại trước khi lưu.');
                        if (!$variant && $price === '' && $stock === '') continue;
                        $check(ctype_digit($price) && (int)$price > 0 && ctype_digit($stock),
                            'Mỗi phiên bản cần giá nguyên dương và số lượng từ 0 trở lên.');
                        if ($variant) {
                            run('UPDATE variants SET price=?,stock=? WHERE id=?', [$price,$stock,$variant['id']]);
                        } else {
                            run('INSERT INTO variants(game_id,platform,quality,price,stock) VALUES(?,?,?,?,?)',
                                [$id,$platform,$quality,$price,$stock]);
                        }
                        $count++;
                    }
                    $check($count, 'Hãy nhập ít nhất một phiên bản.');
                    run('DELETE FROM game_genres WHERE game_id=?', [$id]);
                    foreach (rows('SELECT id FROM genres') as $genre) {
                        if (isset($_POST['genre'][$genre['id']])) {
                            run('INSERT INTO game_genres(game_id,genre_id) VALUES(?,?)', [$id,$genre['id']]);
                        }
                    }
                    $back = '/admin/products';
                }
            } else {
                throw new DomainException('Thao tác không hợp lệ.');
            }
            $pdo->commit();
            flash($notice ?? 'Đã lưu thay đổi.');
            redirect($back);
        } catch (DomainException|PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $ex instanceof DomainException ? $ex->getMessage() :
                'Không thể lưu. Hãy kiểm tra mã, đường dẫn trùng hoặc dữ liệu vượt giới hạn.';
            $id = (int)($_GET['id'] ?? 0);
        }
    }
    if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif ?>
    <?php if ($path === '/admin'): require __DIR__.'/admin-overview.php'; ?>
    <?php elseif ($path === '/admin/sales'): require __DIR__.'/admin-sales.php'; ?>
    <?php elseif ($path === '/admin/customers'): require __DIR__.'/admin-customers.php'; ?>
    <?php elseif ($path === '/admin/products'): require __DIR__.'/admin-products.php'; ?>
    <?php elseif ($path === '/admin/product'):
        $g = $id ? one('SELECT * FROM games WHERE id=?', [$id]) : ['active'=>1];
        $variants = rows('SELECT * FROM variants WHERE game_id=?', [$id]);
        $selected = array_column(rows('SELECT genre_id FROM game_genres WHERE game_id=?', [$id]),'genre_id');
        if (!$g): ?>Không tìm thấy sản phẩm.
        <?php else:
            $val = fn($key) => e($post ? $field($key) : ($g[$key] ?? '')); ?>
            <form class="ad-card" method="post">
                <?= csrf() ?>
                <div class="ad-edit">
                <img id="cover" alt="Bìa game" hidden>
                <div class="ad-grid">
                <label>Tên game<input name="name" value="<?= $val('name') ?>" required maxlength="255"></label>
                <label>Mã sản phẩm<input name="sku" value="<?= $val('sku') ?>" required maxlength="100"></label>
                <label>Đường dẫn<input name="slug" value="<?= $val('slug') ?>" placeholder="elden-ring" pattern="[a-z0-9]+(-[a-z0-9]+)*" maxlength="200" required></label>
                <label>Ảnh bìa<select name="image" required>
                    <option value="">Chọn ảnh</option>
                    <?php foreach ($art as $src=>$file): ?>
                        <option value="<?= e($src) ?>" <?= $val('image') === e($src) ? 'selected':'' ?>><?= e($file) ?></option>
                    <?php endforeach ?>
                </select></label>
                </div>
                </div>
                <script>
                const picker = document.querySelector('select[name=image]');
                const cover = document.getElementById('cover');
                function previewCover() {
                    cover.hidden = !picker.value;
                    if (picker.value) cover.src = picker.value;
                }
                picker.addEventListener('change', previewCover);
                previewCover();
                </script>
                <label>Mô tả<textarea name="description" rows="3"><?= $val('description') ?></textarea></label>
                <fieldset class="ad-row"><legend>Thể loại</legend>
                <?php foreach (rows('SELECT * FROM genres ORDER BY name') as $genre): $gid = $genre['id']; ?>
                    <label><input type="checkbox" name="genre[<?= $gid ?>]" <?= ($post ? isset($_POST['genre'][$gid]) : in_array($gid,$selected))?'checked':'' ?>> <?= e($genre['name']) ?></label>
                <?php endforeach ?>
                </fieldset>
                <h2>Giảm giá trực tiếp</h2>
                <label>Mức giảm (%)<input type="number" min="0" max="99" required name="sale_percent" value="<?= $post ? $val('sale_percent') : (int)($g['sale_percent'] ?? 0) ?>"></label>
                <p>Áp dụng cho mọi phiên bản. Nhập 0 để bán theo giá gốc.</p>
                <h2>Phiên bản</h2>
                <p>Để trống cả hai ô nếu không bán phiên bản mới. Nhập tồn kho 0 khi hết hàng.</p>
                <?php foreach ($types as $i=>[$platform,$quality]):
                    $v = array_find($variants, fn($v) => $v['platform']===$platform && $v['quality']===$quality);
                    $sameStock = $post && $field("old$i") === (string)($v['stock'] ?? '');
                    ?>
                    <div class="ad-variant ad-line">
                        <b><?= e(platformName($platform)) ?> · <?= e($quality) ?><output></output></b>
                        <label>Giá gốc (₫)<input type="number" min="1" name="price<?= $i ?>" value="<?= e($post ? $field("price$i") : (string)($v['price'] ?? '')) ?>" <?= $v?'required':'' ?>></label>
                        <label>Tồn kho<input type="number" min="0" max="4294967295" name="stock<?= $i ?>" value="<?= e($sameStock ? $field("stock$i") : (string)($v['stock'] ?? '')) ?>" <?= $v?'required':'' ?>></label>
                        <input type="hidden" name="old<?= $i ?>" value="<?= $v['stock'] ?? '' ?>">
                    </div>
                <?php endforeach ?>
                <label><input type="checkbox" name="active" <?= ($post ? isset($_POST['active']) : $g['active']) ? 'checked':'' ?>> Hiện trên cửa hàng</label>
                <button>Lưu sản phẩm</button>
                <script>
                const discount = document.querySelector('[name=sale_percent]');
                function previewPrices() {
                    for (const row of document.querySelectorAll('.ad-variant')) {
                        const price = row.querySelector('[name^=price]');
                        const reduced = Math.max(1,Math.round(price.valueAsNumber*(100-discount.valueAsNumber)/100));
                        row.querySelector('output').textContent = discount.validity.valid && discount.valueAsNumber>0 && price.validity.valid && price.value
                            ? 'Giá bán '+reduced.toLocaleString('vi-VN')+' ₫' : '';
                    }
                }
                discount.form.addEventListener('input',previewPrices);
                previewPrices();
                </script>
            </form>
        <?php endif ?>
    <?php elseif ($path === '/admin/genres'): ?>
        <?php foreach (array_merge([['id'=>0,'name'=>'','slug'=>'']],rows('SELECT * FROM genres ORDER BY name')) as $genre): ?>
            <form class="ad-row ad-line" method="post" action="?id=<?= $genre['id'] ?>">
                <?= csrf() ?>
                <label>Tên thể loại<input name="name" value="<?= e($genre['name']) ?>" maxlength="150" required></label>
                <label>Đường dẫn<input name="slug" value="<?= e($genre['slug']) ?>" maxlength="150" pattern="[a-z0-9]+(-[a-z0-9]+)*" required></label>
                <button><?= $genre['id']?'Lưu':'Thêm thể loại' ?></button>
            </form>
        <?php endforeach ?>
    <?php elseif ($path === '/admin/coupons'): ?>
        <?php foreach (array_merge([['code'=>'','amount'=>'','percent_off'=>0,'active'=>1]],rows('SELECT * FROM coupons ORDER BY code')) as $coupon): ?>
            <form method="post" class="ad-row ad-line"><?= csrf() ?>
                <label>Mã ưu đãi<input name="code" required maxlength="40" value="<?= e($coupon['code']) ?>" <?= $coupon['code'] !== '' ? 'readonly' : '' ?>></label>
                <label>Mức giảm<input name="amount" type="number" min="1" required value="<?= e($coupon['amount']) ?>"></label>
                <label>Đơn vị<select name="unit"><option value="vnd">₫</option><option value="percent" <?= $coupon['percent_off'] ? 'selected' : '' ?>>%</option></select></label>
                <label><input type="checkbox" name="active" <?= $coupon['active'] ? 'checked' : '' ?>> Đang áp dụng</label>
                <button><?= $coupon['code'] !== '' ? 'Lưu' : 'Thêm mã' ?></button>
            </form>
        <?php endforeach ?>
    <?php elseif ($path === '/admin/orders'): require __DIR__.'/admin-orders.php'; ?>
    <?php elseif ($path === '/admin/reviews'):
        $reviews = rows('SELECT r.*,g.name FROM reviews r JOIN games g ON g.id=r.game_id ORDER BY r.approved,r.id DESC');
        if (!$reviews) echo '<div class="ad-card">Chưa có đánh giá.</div>';
        foreach ($reviews as $r): ?>
            <article class="ad-card">
                <b><?= e($r['name']) ?> · <?= (int)$r['rating'] ?>/5</b>
                <small><?= e($r['author']) ?> · <?= $r['updated_at'] ? 'Đã sửa '.e($r['updated_at']) : e($r['created_at']) ?> · <?= $r['approved']?'Đã duyệt':'Chờ duyệt' ?></small>
                <p><?= nl2br(e($r['body'])) ?></p>
                <form method="post" action="?id=<?= $r['id'] ?>"><?= csrf() ?><input type="hidden" name="revision" value="<?= (int)$r['revision'] ?>"><button name="approved" value="<?= 1-$r['approved'] ?>"><?= $r['approved']?'Ẩn đánh giá':'Duyệt đăng' ?></button></form>
            </article>
        <?php endforeach ?>
    <?php else: http_response_code(404); endif ?>

<?php
})($path);
