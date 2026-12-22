<?php
$available = array_filter($variants,static fn($v)=>$v['stock']>0);
$systems = array_values(array_unique(array_column($variants,'platform')));
$preferred = is_string($_GET['may'] ?? null) ? $_GET['may'] : '';
$chosen = in_array($preferred,$systems,true) ? $preferred : (array_values($available)[0]['platform'] ?? $systems[0] ?? '');
$originals = array_column($available,'original_price');
$prices = array_column($available,'price');
?>
<div class="tl-buy">
    <?php if (!$prices): ?>
        <strong>Hết hàng</strong>
    <?php else: ?>
    <div class="price-line">
        <div>
        <?php if ($game['sale_percent']): ?>
        <div class="sale-line"><del><?= money(min($originals)) ?><?= min($originals)!==max($originals)?' – '.money(max($originals)):'' ?></del> <?= saleBadge($game['sale_percent']) ?></div>
        <?php endif ?>
        <p class="price" aria-live="polite"><?= money(min($prices)) ?><?= min($prices)!==max($prices)?' – '.money(max($prices)):'' ?></p>
        </div>
        <span role="status"></span>
    </div>
    <form method="post" class="cart">
        <?= csrf() ?>
        <input type="hidden" name="action" value="add">
        <fieldset class="system-picker" hidden>
            <legend>Hệ máy</legend>
            <div>
            <?php foreach ($systems as $platform): ?>
                <label>
                    <input type="radio" name="platform" value="<?= e($platform) ?>" <?= $platform===$chosen?'checked':'' ?>>
                    <span><?= e(platformName($platform)) ?></span>
                </label>
            <?php endforeach ?>
            </div>
        </fieldset>
        <fieldset class="edition-picker">
            <legend>Tình trạng đĩa</legend>
            <div>
            <?php foreach ($variants as $v):
                $remaining = max(0,$v['stock'] - ($_SESSION['cart'][$v['id']] ?? 0)); ?>
                <label>
                    <input type="radio" name="variant_id" value="<?= (int)$v['id'] ?>" required
                        data-system="<?= e($v['platform']) ?>" data-original="<?= (int)$v['original_price'] ?>" data-price="<?= (int)$v['price'] ?>"
                        data-max="<?= $remaining ?>" data-stock="<?= (int)$v['stock'] ?>" <?= $remaining?'':'disabled' ?>>
                    <span class="edition-copy">
                        <strong><span class="fallback-platform"><?= e(platformName($v['platform'])) ?> · </span><?= e($v['quality']) ?></strong>
                        <?php if ($game['sale_percent']): ?><del><?= money($v['original_price']) ?></del><?php endif ?>
                        <b><?= money($v['price']) ?></b>
                        <small><?= !$v['stock'] ? 'Hết hàng' : ($remaining ? 'Còn '.(int)$v['stock'].' đĩa' : 'Đã thêm hết vào giỏ') ?></small>
                    </span>
                </label>
            <?php endforeach ?>
            </div>
        </fieldset>
        <div class="quantity">
            <div class="stepper">
                <button type="button" aria-label="Giảm số lượng" hidden>−</button>
                <input type="number" aria-label="Số lượng" name="quantity" min="1" value="1" required>
                <button type="button" aria-label="Tăng số lượng" hidden>+</button>
            </div>
            <button type="submit" class="button alt">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 3h3l3 13h11l3-10H6m9 3v5m-2.5-2.5h5"/><circle cx="10" cy="20" r="1.3"/><circle cx="18" cy="20" r="1.3"/></svg>
                Thêm vào giỏ hàng
            </button>
        </div>
    </form>
    <?php endif ?>
    <?php if (array_intersect_key($_SESSION['cart'] ?? [],array_column($variants,null,'id'))): ?>
        <a class="cart-shortcut" href="/cart">Xem giỏ hàng →</a>
    <?php endif ?>
</div>
