<section class="page basket">
    <header class="basket-hero">
        <div><a href="/">Trang chủ</a><span aria-hidden="true">/</span><a href="/shop">Kho game</a></div>
        <h1>Giỏ hàng <small data-count><?= (int)array_sum($cart) ?> đĩa</small></h1>
    </header>
    <?php if (!$items): ?>
        <?php require __DIR__.'/cart-empty.php'; ?>
    <?php else: ?>
    <form method="post" class="basket-layout" data-shipping="<?= $shippingFee ?>"
        data-amount="<?= (int)($coupon['amount'] ?? 0) ?>" data-percent="<?= (int)($coupon['percent_off'] ?? 0) ?>">
        <?= csrf() ?>
        <input type="hidden" name="cart_prices" value="<?= e(implode(',',array_column($items,'price'))) ?>">
        <input type="hidden" name="cart_ids" value="<?= e(implode(',',array_keys($byId))) ?>">
        <button hidden type="submit">Lưu số lượng</button>
        <section class="basket-items">
            <div class="basket-select">
                <label><input type="checkbox" data-all hidden> Chọn tất cả</label>
                <span data-chosen aria-live="polite">Đã chọn <?= array_sum($selected) ?> đĩa</span>
            </div>
            <?php foreach ($items as $item):
                $id = (int)$item['variant_id'];
                $qty = (int)$item['quantity'];
                $max = $item['active'] ? (int)$item['stock'] : 0;
                $href = '/product/'.rawurlencode($item['slug']).'?may='.rawurlencode($item['platform']);
                $system = platformName($item['platform']);
                $description = e($item['name'].' · '.$system.' · '.$item['quality']);
            ?>
            <article class="basket-row" data-unit="<?= (int)$item['price'] ?>">
                <label class="basket-pick">
                    <input type="checkbox" name="selected[<?= $id ?>]" value="1" aria-label="Chọn <?= $description ?>"
                        <?= isset($selected[$id]) ? 'checked' : '' ?> <?= !$max ? 'disabled' : '' ?>>
                </label>
                <a class="basket-game" <?= $item['active'] ? 'href="'.e($href).'"' : '' ?>>
                    <img src="<?= e($item['image']) ?>" alt="">
                    <div>
                        <h3><?= e($item['name']) ?></h3>
                        <div class="basket-tags"><b><?= e($system) ?></b><span><?= e($item['quality']) ?></span></div>
                        <small>Đơn giá <?php if ($item['sale_percent']): ?><del><?= money($item['original_price']) ?></del> <?= saleBadge($item['sale_percent']) ?> <?php endif ?><?= money($item['price']) ?></small>
                        <?php if (!$available($item)): ?>
                        <span class="basket-warning"><?= $max ? 'Chỉ còn '.$max.' đĩa' : 'Hết hàng' ?></span>
                        <?php endif ?>
                    </div>
                </a>
                <div class="basket-step">
                    <button type="button" hidden aria-label="Giảm số lượng <?= $description ?>">−</button>
                    <input aria-label="Số lượng <?= $description ?>" type="number" inputmode="numeric" min="1" max="<?= $max ?>" <?= !$max ? 'disabled' : 'required' ?> name="cart[<?= $id ?>][qty]" value="<?= $qty ?>">
                    <button type="button" hidden aria-label="Tăng số lượng <?= $description ?>">+</button>
                </div>
                <strong class="row-sum"><?= money($item['price']*$qty) ?></strong>
                <button class="basket-remove" type="submit" name="remove_item" value="<?= $id ?>" formnovalidate aria-label="Xóa <?= $description ?>" title="Xóa khỏi giỏ">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7"/></svg>
                </button>
            </article>
            <?php endforeach ?>
            <div class="basket-actions">
                <a href="/shop">← Tiếp tục mua hàng</a>
                <noscript><button type="submit" name="update_cart" value="1">Cập nhật giỏ hàng</button></noscript>
                <span class="basket-sync" role="status"></span>
                <button type="button" data-retry hidden>Thử lại</button>
            </div>
        </section>
        <aside class="basket-summary">
            <h2>Tóm tắt đơn hàng</h2>
            <div class="basket-coupon">
                <div><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 5h20v4a3 3 0 0 0 0 6v4H2v-4a3 3 0 0 0 0-6zM15 5v2m0 4v2m0 4v2"/></svg>Mã ưu đãi</div>
                <?php if ($code): ?>
                    <b><?= e($code) ?></b><button name="remove_coupon" value="1">Gỡ mã</button>
                <?php else: ?>
                    <input name="coupon_code" aria-label="Mã ưu đãi" aria-describedby="coupon-error" placeholder="Nhập mã ưu đãi" maxlength="40">
                    <button name="apply_coupon" value="1">Áp dụng</button>
                    <p id="coupon-error" role="alert"></p>
                <?php endif ?>
            </div>
            <?php require __DIR__.'/basket-totals.php'; ?>
            <button class="basket-proceed" name="proceed" value="1" formnovalidate><?= $customerId ? 'Tiến hành thanh toán' : 'Đăng nhập để thanh toán' ?> <span aria-hidden="true">→</span></button>
            <small data-hint>COD hoặc chuyển khoản QR mô phỏng</small>
        </aside>
    </form>
    <script src="/basket.js?v=<?= filemtime(__DIR__.'/../public/basket.js') ?>"></script>
    <?php endif ?>
</section>
