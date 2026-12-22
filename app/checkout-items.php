<ul class="checkout-list">
    <?php foreach ($items as $item): ?>
    <li>
        <?php if (!empty($item['image'])): ?>
        <img src="<?= e($item['image']) ?>" alt="">
        <?php else: ?>
        <span class="receipt-disc" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="3"/></svg></span>
        <?php endif ?>
        <div><strong><?= e($item['name']) ?></strong>
            <span><?= e(platformName($item['platform'])) ?> · <?= e($item['quality']) ?></span>
        </div>
        <div class="checkout-price"><?php if ($item['sale_percent']): ?><div><del><?= money($item['original_price']*$item['quantity']) ?></del> <?= saleBadge($item['sale_percent']) ?></div><?php endif ?><?= money($item['price']*$item['quantity']) ?><span>× <?= (int)$item['quantity'] ?></span></div>
    </li>
    <?php endforeach ?>
</ul>
<?php require __DIR__.'/basket-totals.php'; ?>
