<?php
$shopGenres = rows('SELECT DISTINCT t.slug,t.name FROM genres t JOIN game_genres gg ON gg.genre_id=t.id
                    JOIN games g ON g.id=gg.game_id WHERE g.active=1 ORDER BY t.name');
$shopSystem = isset($systems[$catalogFilters['may']]) ? $catalogFilters['may'] : '';
$shopReset = '/shop?'.http_build_query(['may'=>$shopSystem,'orderby'=>$sort]);
?>
<form class="shop-refine" method="get" action="/shop" aria-label="Lọc kho game">
    <input type="hidden" name="may" value="<?= e($shopSystem) ?>">
    <input type="hidden" name="orderby" value="<?= e($sort) ?>">
    <label>Tên game
        <input type="search" name="tu-khoa" placeholder="Tìm theo tên…" value="<?= e($catalogFilters['tu-khoa']) ?>">
    </label>
    <fieldset>
        <legend>Thể loại</legend>
        <small>Game phải có đủ các thể loại đã chọn.</small>
        <?php foreach ($shopGenres as $shopGenre): ?>
        <label class="sr-genre">
            <input type="checkbox" name="the-loai[]" value="<?= e($shopGenre['slug']) ?>" <?= in_array($shopGenre['slug'],$catalogFilters['the-loai'],true) ? 'checked' : '' ?>>
            <?= genreIcon($shopGenre['slug']) ?>
            <span><?= e($shopGenre['name']) ?></span>
        </label>
        <?php endforeach ?>
    </fieldset>
    <fieldset>
        <legend>Khoảng giá (₫)</legend>
        <div class="sr-range">
            <?php foreach (['gia-tu'=>'Từ','gia-den'=>'Đến'] as $priceKey=>$priceLabel): ?>
            <label><?= $priceLabel ?>
                <input type="number" name="<?= $priceKey ?>" inputmode="numeric" min="0" max="999999999999" step="1" value="<?= e($catalogFilters[$priceKey]) ?>" placeholder="<?= $priceKey === 'gia-tu' ? '0' : 'Tối đa' ?>">
            </label>
            <?php endforeach ?>
        </div>
    </fieldset>
    <div class="sr-actions">
        <a href="<?= e($shopReset) ?>">Xóa lọc</a>
        <button type="submit">Áp dụng</button>
    </div>
</form>
