<?php
$platformLinks = ['ps5'=>'PS5', 'ps4'=>'PS4', 'switch'=>'Nintendo Switch'];
$genres = $shopGenres ?? rows('SELECT DISTINCT t.slug,t.name FROM genres t JOIN game_genres gg ON gg.genre_id=t.id
                JOIN games g ON g.id=gg.game_id WHERE g.active=1 ORDER BY t.name');
$finder = $catalogFilters ?? ['tu-khoa'=>'','the-loai'=>[],'may'=>'','gia-tu'=>'','gia-den'=>''];
$keyword = $finder['tu-khoa'];
$filterCount = count($finder['the-loai']) + count(array_filter([$finder['may'],$finder['gia-tu'],$finder['gia-den']], 'strlen'));
?>
<!doctype html>
<html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?><?= $title === 'Trạm Lưu' ? '' : ' – Trạm Lưu' ?></title>
<?php
$sheets = ['style.css','hearts.css'];
if ($controller==='product') $sheets[] = 'product-reviews.css';
if (isset($shopGenres)) $sheets[] = 'shop-filter.css';
if ($controller === 'cart') {
    $sheets[] = 'basket.css';
    if ($path !== '/cart') $sheets[] = 'checkout.css';
    if ($order) { $sheets[] = 'cart.css'; $sheets[] = 'order-steps.css'; }
    if ($path === '/cart' && !$items) $sheets[] = 'cart-empty.css';
} else $sheets[] = $path === '/' ? 'home.css' : $controller.'.css';
if ($path==='/my-account') {
    $sheets[] = 'member-settings.css';
    $sheets[] = 'order-history.css';
}
$sheets[] = 'sale.css';
foreach ($sheets as $sheet): if (!is_file(__DIR__.'/../public/'.$sheet)) continue; ?>
<link rel="stylesheet" href="/<?= e($sheet) ?>?v=<?= filemtime(__DIR__.'/../public/'.$sheet) ?>">
<?php endforeach ?>
<meta name="favorites-token" content="<?= e($_SESSION['csrf']) ?>">
<script defer src="/hearts.js?v=<?= filemtime(__DIR__.'/../public/hearts.js') ?>"></script>
</head>
<body id="top" class="<?= $path === '/' ? 'home' : '' ?>">
<a class="skip" href="#main">Đến nội dung chính</a>
<header class="mast"><div class="wrap bar">
    <a class="brand" href="/"><i class="save-icon" aria-hidden="true"></i>Trạm Lưu</a>
    <form class="finder" role="search" method="get" action="/shop">
        <input type="search" name="tu-khoa" aria-label="Tên game" placeholder="Tìm tên game…" value="<?= e($keyword) ?>">
        <details class="finder-filters">
            <summary><i aria-hidden="true" class="sliders"></i>Bộ lọc<?php if ($filterCount): ?><b><?= $filterCount ?></b><?php endif ?></summary>
            <div class="finder-panel">
                <fieldset>
                    <legend>Thể loại</legend>
                    <small>Game phải có đủ tất cả thể loại đã chọn.</small>
                    <div class="finder-genres">
                        <?php foreach ($genres as $genre): ?>
                        <label><input type="checkbox" name="the-loai[]" value="<?= e($genre['slug']) ?>" <?= in_array($genre['slug'],$finder['the-loai'],true) ? 'checked' : '' ?>><?= e($genre['name']) ?></label>
                        <?php endforeach ?>
                    </div>
                </fieldset>
                    <label class="finder-system">Hệ máy<select name="may">
                        <option value="">Tất cả</option>
                        <?php foreach ($platformLinks as $key=>$option): ?>
                        <option value="<?= e($key) ?>" <?= $finder['may'] === $key ? 'selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach ?>
                    </select></label>
                <?php foreach (['gia-tu'=>'Giá từ (₫)','gia-den'=>'Giá đến (₫)'] as $key=>$label): ?>
                <label><?= $label ?><input type="number" inputmode="numeric" min="0" max="999999999999" step="1" name="<?= $key ?>" placeholder="<?= $key === 'gia-tu' ? '0' : 'Không giới hạn' ?>" value="<?= e($finder[$key]) ?>"></label>
                <?php endforeach ?>
                <div class="finder-actions">
                    <a href="/shop<?= $keyword !== '' ? '?tu-khoa='.rawurlencode($keyword) : '' ?>">Xóa bộ lọc</a>
                    <button class="finder-apply" type="submit">Áp dụng</button>
                </div>
            </div>
        </details>
        <button aria-label="Tìm game"><span aria-hidden="true"></span></button>
    </form>
    <div class="bar-actions">
    <?php if (!empty($_SESSION['tl_admin'])): ?>
        <details class="user-menu">
            <summary class="user-link">Quản trị</summary>
            <div>
                <a href="/admin">Trang quản trị</a>
                <form method="post" action="/logout"><?= csrf() ?><button>Đăng xuất</button></form>
            </div>
        </details>
    <?php elseif (isset($_SESSION['customer'])):
        $displayName = $_SESSION['customer']['name'];
        $shortName = preg_replace('/^.*\s+/us','',trim($displayName));
        $avatar = !empty($_SESSION['customer']['has_avatar'])
            ? '<img src="/my-account/avatar" alt="">'
            : '<span class="user-initials" aria-hidden="true">'.e(memberInitials($displayName)).'</span>';
        $shortcuts = [
            ['/my-account','Tài khoản của tôi','M16 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21v-2a6 6 0 0 1 6-5h4a6 6 0 0 1 6 6v1'],
            ['/favorites','Game yêu thích',HEART_PATH],
            ['/my-account#orders','Đơn hàng của tôi','M3 7l9-5 9 5v10l-9 5-9-5zM3 7l9 5 9-5M12 12v10M7.5 4.5l9 5'],
            ['/my-account?edit=profile','Hồ sơ và địa chỉ','M3 21l1-5L17 3l4 4L8 20zM14 6l4 4M13 21h8'],
            ['/my-account?edit=password','Đổi mật khẩu','M5 10h14v11H5zM8 10V7a4 4 0 0 1 8 0v3M12 14v3'],
        ]; ?>
        <details class="user-menu member-menu">
            <summary class="user-link member-link" aria-label="<?= e($displayName) ?>" title="<?= e($displayName) ?>">
                <?= $avatar ?>
                <span class="user-full"><?= e($displayName) ?></span>
                <span class="user-short"><?= e($shortName) ?></span>
            </summary>
            <div class="member-panel">
                <div class="menu-identity">
                    <?= $avatar ?>
                    <div><b><?= e($displayName) ?></b><small><?= e($_SESSION['customer']['email']) ?></small></div>
                </div>
                <?php foreach ($shortcuts as [$href,$label,$icon]): ?>
                    <a href="<?= e($href) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $icon ?>"/></svg><?= e($label) ?></a>
                <?php endforeach ?>
                <form method="post" action="/logout"><?= csrf() ?><button>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H4v16h6m-1-8h12m-5-5 5 5-5 5"/></svg>Đăng xuất
                </button></form>
            </div>
        </details>
    <?php else: ?>
        <a class="user-link" href="/login">Đăng nhập</a>
    <?php endif ?>
    <a href="/favorites" class="fav-link" aria-label="Game yêu thích, <?= count($favoriteIds) ?> game" title="Game yêu thích" <?= $path==='/favorites'?'aria-current="page"':'' ?>>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= HEART_PATH ?>"/></svg>
        <b data-fav-count <?= !$favoriteIds?'hidden':'' ?>><?= count($favoriteIds) ?></b>
    </a>
    <a class="bag" href="/cart" aria-label="Giỏ hàng, <?= (int)array_sum($_SESSION['cart'] ?? []) ?> sản phẩm">
        <img src="/art/shopping-cart.svg" width="23" height="23" alt="">
        <span>Giỏ hàng</span><b><?= (int)array_sum($_SESSION['cart'] ?? []) ?></b>
    </a>
    </div>
</div>
<div class="store-strip">
    <nav class="wrap store-links" aria-label="Danh mục game">
        <a href="/shop" <?= ($base ?? '')==='/shop' && $path!=='/' && !in_array($sort ?? '',['date','price'],true) ? 'aria-current="page"':'' ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/></svg>Kho game
        </a>
        <?php foreach ($platformLinks as $key=>$label): ?>
        <a href="/product-category/<?= $key ?>" <?= ($category ?? null)===$key?'aria-current="page"':'' ?>><?php if ($key==='switch'): ?><span><span class="console-prefix">Nintendo </span>Switch</span><?php else: ?><?= e($label) ?><?php endif ?></a>
        <?php endforeach ?>
        <?php if ($genres): ?>
        <details class="genre-menu">
            <summary>Thể loại</summary>
            <div>
                <?php foreach ($genres as $genre): ?>
                <a href="/product-tag/<?= rawurlencode($genre['slug']) ?>" <?= ($tag['slug'] ?? '')===$genre['slug']?'aria-current="page"':'' ?>><?= e($genre['name']) ?></a>
                <?php endforeach ?>
            </div>
        </details>
        <?php endif ?>
        <a class="fresh-link" href="/shop?orderby=date" <?= ($base ?? '')==='/shop' && $path!=='/' && ($sort ?? '')==='date'?'aria-current="page"':'' ?>>
            <svg viewBox="0 0 20 20" aria-hidden="true"><path fill="currentColor" stroke="none" d="M3 2h14v2h-2v2h-2v2h2v2h2v2H5v6H3z"/></svg>Game mới về
        </a>
        <a class="price-link" href="/shop?orderby=price" <?= ($base ?? '')==='/shop' && ($sort ?? '')==='price'?'aria-current="page"':'' ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h10m-10 6h7m-7 6h4M17 3v17m-5-5 5 5 5-5"/></svg>Giá thấp đến cao
        </a>
    </nav>
</div>
</header>
<script>
(() => {
    const menus = document.querySelectorAll('.mast details');
    function closeOutside(event) {
        for (const menu of menus) {
            const area = menu.closest('.finder') || menu;
            if (!area.contains(event.target) || (event.type==='click' && event.target.closest('a'))) menu.open = false;
        }
    }
    document.addEventListener('focusin',closeOutside);
    document.addEventListener('click',closeOutside);
    window.addEventListener('pageshow', () => menus.forEach(menu => menu.open = false));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            for (const menu of menus) {
                if (!menu?.open) continue;
                menu.open = false;
                menu.querySelector('summary').focus();
            }
        }
    });
})();
</script>
<main class="wrap" id="main">
