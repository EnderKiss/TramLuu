<?php
$selectedPlatform = $catalogFilters['may'] ?? ($system ?? '');
$showEditions = isset($editions);
?>
<div class="catalog">
<?php foreach ($games as $game): ?>
    <div class="game-tile">
    <a class="game" href="/product/<?= e($game['slug']) ?><?= $selectedPlatform && in_array($selectedPlatform,explode(',',$game['platforms']),true) ? '?may='.rawurlencode($selectedPlatform) : '' ?>">
        <div class="case">
            <?= saleBadge($game['sale_percent']) ?>
            <img loading="lazy" src="<?= e($game['image']) ?>" alt="">
            <?php if (!$game['stock']): ?><strong>Hết hàng</strong><?php endif ?>
        </div>
        <div class="game-info">
            <div class="platform-tags">
            <?php foreach ($labels($game) as $label): ?>
                <small><?= e($label) ?></small>
            <?php endforeach ?>
            </div>
            <h3><?= e($game['name']) ?></h3>
            <span class="card-price">
                <?php if ($game['sale_percent']): ?>
                <del><?= money($game['original_min']) ?><?= $showEditions && $game['original_min'] != $game['original_max'] ? ' – '.money($game['original_max']) : '' ?></del>
                <?php endif ?>
                <?php if (!$showEditions && $game['min_price'] != $game['max_price']): ?>Từ <?php endif ?>
                <b><?= money($game['min_price']) ?><?= $showEditions && $game['min_price'] != $game['max_price'] ? ' – '.money($game['max_price']) : '' ?></b>
            </span>
        </div>
        <?php if ($showEditions): ?>
        <div class="edition-prices">
            <?php foreach ($editions[$game['id']] ?? [] as $edition): ?>
                <div><span><?= e(platformName($edition['platform'])) ?> · <?= e($edition['quality']) ?></span>
                    <b><?php if ($game['sale_percent'] && $edition['stock']): ?><del><?= money($edition['original_price']) ?></del> <?php endif ?><?= $edition['stock'] ? money($edition['price']) : 'Hết hàng' ?></b></div>
            <?php endforeach ?>
        </div>
        <?php endif ?>
    </a>
    <?php favoriteButton($game,$favoriteIds); ?>
    </div>
<?php endforeach ?>
</div>
