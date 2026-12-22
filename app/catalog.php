<?php
$param = static fn(string $key): string => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
$systems = [''=>'Tất cả','ps5'=>'PS5','ps4'=>'PS4','switch'=>'Nintendo Switch'];
$genreSlugs = [];
foreach ((array)($_GET['the-loai'] ?? []) as $slug) {
    if (is_string($slug) && trim($slug) !== '') $genreSlugs[] = trim($slug);
}
$catalogFilters = [
    'tu-khoa'=>$param('tu-khoa') !== '' ? $param('tu-khoa') : $param('s'),
    'the-loai'=>array_values(array_unique($genreSlugs)), 'may'=>$param('may'),
    'gia-tu'=>$param('gia-tu'), 'gia-den'=>$param('gia-den'),
];
foreach (['gia-tu','gia-den'] as $key) {
    if (!preg_match('/^[0-9]{1,12}$/D', $catalogFilters[$key])) $catalogFilters[$key] = '';
}
if ($catalogFilters['gia-den'] !== '' && (int)$catalogFilters['gia-tu'] > (int)$catalogFilters['gia-den']) {
    [$catalogFilters['gia-tu'],$catalogFilters['gia-den']] = [$catalogFilters['gia-den'],$catalogFilters['gia-tu']];
}
$home = $path === '/' && $catalogFilters['tu-khoa'] === '';
$base = preg_replace('~/page/[0-9]+$~D','',$path) ?: '/shop';
$page = preg_match('~/page/([0-9]+)$~D',$path,$match) ? (int)$match[1] : max(1,(int)$param('paged'));

if ($home) {
    $title = 'Trạm Lưu';
    $system = isset($systems[$param('he-may')]) ? $param('he-may') : '';
    $page = 1;
} elseif ($base === '/shop') {
    $title = 'Kho game';
} elseif (preg_match('~^/product-category/(ps4|ps5|switch)$~D',$base,$match)) {
    $category = $match[1];
    $title = $systems[$category];
    $catalogFilters['may'] = $category;
} elseif (preg_match('~^/product-tag/([^/]+)$~D',$base,$match) &&
          ($tag = one('SELECT slug,name FROM genres WHERE slug=?',[rawurldecode($match[1])]))) {
    $title = $tag['name'];
    if (!in_array($tag['slug'], $catalogFilters['the-loai'], true)) $catalogFilters['the-loai'][] = $tag['slug'];
} else {
    http_response_code(404);
    $title = 'Không tìm thấy danh mục';
    echo '<section class="page"><h1>'.e($title).'</h1><a href="/shop">Kho game</a></section>';
    return;
}
$where = ['g.active=1'];
$args = [];
if (!$home) {
    foreach (preg_split('/\s+/',$catalogFilters['tu-khoa'],10,PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
        $where[] = 'LOCATE(?,g.name)>0';
        $args[] = $word;
    }
    $selectedGenres = $catalogFilters['the-loai'];
    if ($selectedGenres) {
        $required = count($selectedGenres);
        $marks = implode(',', array_fill(0, $required, '?'));
        $where[] = "g.id IN (SELECT gg.game_id FROM game_genres gg JOIN genres t ON gg.genre_id=t.id
                    WHERE t.slug IN ($marks) GROUP BY gg.game_id HAVING COUNT(DISTINCT t.id) = $required)";
        array_push($args, ...$selectedGenres);
    }
}
$unit = UNIT_PRICE_SQL;
$offer = [];
$offerArgs = [];
foreach (['may'=>'v.platform = ?', 'gia-tu'=>"$unit >= ?", 'gia-den'=>"$unit <= ?"] as $key=>$condition) {
    $value = $home ? ($key === 'may' ? $system : '') : $catalogFilters[$key];
    if ($value !== '') {
        $offer[] = $condition;
        $offerArgs[] = $value;
    }
}
$offerWhere = $offer ? ' WHERE '.implode(' AND ',$offer) : '';
$from = " FROM games g JOIN (SELECT v.game_id, MIN(v.price) original_min, MAX(v.price) original_max, MIN($unit) min_price, MAX($unit) max_price, SUM(v.stock) stock
          FROM variants v JOIN games g ON g.id=v.game_id $offerWhere GROUP BY v.game_id) offers ON offers.game_id=g.id WHERE ".implode(' AND ',$where);
$args = array_merge($offerArgs,$args);
$sorts = [
    'menu_order'=>['Tên A – Z','g.name ASC'],
    'popularity'=>['Bán chạy',"(SELECT COALESCE(SUM(i.quantity),0) FROM order_items i JOIN orders o ON o.id=i.order_id JOIN variants v ON v.id=i.variant_id WHERE v.game_id=g.id AND o.status IN ('processing','confirmed','shipping','completed')) DESC"],
    'rating'=>['Đánh giá cao','(SELECT AVG(r.rating) FROM reviews r WHERE r.game_id=g.id AND r.approved=1) DESC'],
    'date'=>['Mới nhất','g.id DESC'],
    'price'=>['Giá thấp đến cao','min_price ASC'],
    'price-desc'=>['Giá cao xuống thấp','max_price DESC'],
];
$sort = $home ? 'date' : (isset($sorts[$param('orderby')]) ? $param('orderby') : 'menu_order');
$limit = $home ? 12 : 16;
$total = $home ? 0 : (int)one('SELECT COUNT(*) AS n'.$from,$args)['n'];
$pages = max(1,(int)ceil($total/$limit));
if ($page < 1 || $page > $pages) {
    http_response_code(404);
    $title = 'Không tìm thấy trang';
    echo '<section class="page"><h1>'.e($title).'</h1><a href="'.e($base).'">Về trang đầu</a></section>';
    return;
}
$offset = ($page-1)*$limit;
$platforms = "(SELECT GROUP_CONCAT(DISTINCT v.platform ORDER BY FIELD(v.platform,'switch','ps4','ps5')) FROM variants v WHERE v.game_id=g.id) AS platforms";
$select = "SELECT g.id,g.slug,g.name,g.image,g.sku,g.sale_percent,offers.original_min,offers.original_max,offers.stock,offers.max_price,offers.min_price,$platforms";
$games = rows($select.$from.' ORDER BY '.$sorts[$sort][1].",g.id DESC LIMIT $limit OFFSET $offset",$args);
$labels = static fn(array $game) => array_map('platformName',explode(',',$game['platforms']));
if ($home):
$features = rows("SELECT g.slug,g.name,g.sku,g.sale_percent,$platforms,
    (SELECT MIN(v.price) FROM variants v WHERE v.game_id=g.id AND v.stock>0) original_price,
    (SELECT MIN($unit) FROM variants v WHERE v.game_id=g.id AND v.stock>0) price
    FROM games g WHERE g.active=1 AND g.sku IN ('TL-tsushima','TL-hades','TL-hollow','TL-elden','TL-re4','TL-ori','TL-stray','TL-game-1091500','TL-game-1174180')");
$features = array_column($features,null,'sku');
$slides = array_intersect(['tsushima','game-1091500','ori','game-1174180','stray'],array_map(static fn($sku)=>substr($sku,3),array_keys($features)));
?>
<section class="marquee" aria-label="Game tiêu điểm">
<?php if ($slides): ?>
<div class="spotlight">
<div class="slide-track" aria-live="off">
<?php foreach ($slides as $sku): $product=$features['TL-'.$sku]; ?>
<a class="poster poster-center slide-<?= $sku ?>" href="/product/<?= e($product['slug']) ?>" <?= $sku===reset($slides)?'':'inert' ?>>
    <img src="/art/<?= $sku ?>-wide.jpg" alt="" fetchpriority="<?= $sku===reset($slides)?'high':'low' ?>">
    <div class="poster-copy">
        <span class="system"><?= e(implode(' · ',array_reverse($labels($product)))) ?></span>
        <?php if ($sku==='tsushima'): ?>
        <h1>Ghost of<br><em>Tsushima</em></h1><p>Director’s Cut</p>
        <?php elseif ($sku==='ori'): ?>
        <h1>Ori</h1><p>and the Will of the Wisps</p>
        <?php elseif ($sku==='game-1091500'): ?>
        <h1>Cyberpunk<br><em>2077</em></h1>
        <?php elseif ($sku==='game-1174180'): ?>
        <h1>Red Dead<br>Redemption 2</h1>
        <?php else: ?><h1><?= e($product['name']) ?></h1><?php endif ?>
        <span class="poster-cta">Khám phá game <span aria-hidden="true">↗</span></span>
    </div>
</a>
<?php endforeach ?>
</div>
<?php if (count($slides)>1): ?>
<div class="slide-nav" hidden>
<button aria-label="Game trước"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
<span>1 / <?= count($slides) ?></span>
<button aria-label="Game tiếp theo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
<button class="slide-toggle" aria-label="Tạm dừng chuyển banner"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14M16 5v14"/></svg></button>
</div>
<script>
(() => {
    const slides = document.querySelectorAll('.spotlight .poster');
    const controls = document.querySelector('.slide-nav');
    let current = 0;
    controls.hidden = false;
    const area = controls.parentElement;
    const toggle = controls.querySelector('.slide-toggle');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let paused = motion.matches;
    let timer;
    function schedule() {
        clearTimeout(timer);
        const stopped = paused || document.hidden || slides[current] === document.activeElement;
        slides[0].parentElement.setAttribute('aria-live', stopped ? 'polite' : 'off');
        if (!stopped) timer = setTimeout(() => move(1), 5000);
    }
    function setPaused(value) {
        paused = value;
        toggle.setAttribute('aria-label', paused ? 'Tự động chuyển banner' : 'Tạm dừng chuyển banner');
        toggle.querySelector('path').setAttribute('d', paused ? 'M6 4l13 8-13 8z' : 'M8 5v14M16 5v14');
        schedule();
    }
    toggle.onclick = () => setPaused(!paused);
    motion.addEventListener('change', () => setPaused(motion.matches));
    document.addEventListener('visibilitychange', schedule);
    area.addEventListener('focusin', schedule);
    area.addEventListener('focusout', () => queueMicrotask(schedule));
    setPaused(paused);
    let transitions = [];
    function move(step) {
        transitions.forEach(animation => animation.cancel());
        const outgoing = slides[current];
        const focused = document.activeElement === outgoing;
        outgoing.inert = true;
        current = (current + step + slides.length) % slides.length;
        const incoming = slides[current];
        incoming.inert = false;
        if (!motion.matches) {
            const timing = {duration: 520, easing: 'cubic-bezier(.22,.72,.22,1)'};
            const frame = x => ({transform: 'translateX('+x+'%)', visibility: 'visible'});
            transitions = [
                outgoing.animate([frame(0), frame(-100*step)], timing),
                incoming.animate([frame(100*step), frame(0)], timing)
            ];
        }
        if (focused) incoming.focus({preventScroll:true});
        controls.querySelector('span').textContent = (current+1)+' / '+slides.length;
        schedule();
    }
    controls.querySelectorAll('button:not(.slide-toggle)').forEach((button,index) => {
        button.onclick = () => move(index ? 1 : -1);
    });
    area.addEventListener('keydown', event => {
        if (!['ArrowLeft','ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        move(event.key==='ArrowRight' ? 1 : -1);
    });
    let start;
    area.addEventListener('touchstart', e => {
        clearTimeout(timer);
        start = e.touches.length===1 ? e.touches[0] : null;
    },{passive:true});
    area.addEventListener('touchend', e => {
        schedule();
        if (!start) return;
        const end = e.changedTouches[0];
        const dx = end.clientX - start.clientX;
        if (Math.abs(dx)>55 && Math.abs(dx)>Math.abs(end.clientY-start.clientY)*1.5) move(dx<0?1:-1);
        start = null;
    });
    area.addEventListener('touchcancel', () => { start = null; schedule(); });
})();
</script>
<?php endif ?>
</div>
<?php endif ?>
<?php foreach (['hades'=>'left','hollow'=>'right'] as $sku=>$position):
    if (!($product = $features['TL-'.$sku] ?? null)) continue; ?>
<a class="poster poster-<?= $position ?>" href="/product/<?= e($product['slug']) ?>">
    <img src="/art/<?= $sku ?>-wide.jpg" alt="">
    <div class="poster-copy">
        <span class="system"><?= e(implode(' · ',array_reverse($labels($product)))) ?></span>
        <h2><?= e($product['name']) ?></h2>
        <small><?php if ($product['price'] && $product['sale_percent']): ?><del><?= money($product['original_price']) ?></del> <?= saleBadge($product['sale_percent']) ?> <?php endif ?><?= $product['price'] ? 'Từ '.money($product['price']) : 'Hết hàng' ?></small>
    </div>
</a>
<?php endforeach ?>
</section>
<section class="shelf" id="ke-game">
    <div class="shelf-heading">
    <h2>Game mới về</h2>
    <nav class="filters" aria-label="Lọc kệ game theo hệ máy">
        <?php foreach ($systems as $slug=>$label): ?>
        <a <?= $slug === $system ? 'aria-current="true"' : '' ?> href="/<?= $slug ? '?he-may='.$slug : '' ?>#ke-game"><?= $label ?></a>
        <?php endforeach ?>
    </nav>
    <a href="/shop?orderby=date<?= $system ? '&amp;may='.$system : '' ?>">Xem tất cả <span aria-hidden="true">↗</span></a>
    </div>
    <?php require __DIR__.'/game-grid.php'; ?>
    <?php if (!$games): ?><p>Chưa có game cho hệ máy này.</p><?php endif ?>
</section>
<section class="campaign-pair" aria-label="Đĩa game nổi bật">
<?php foreach (['elden','re4'] as $sku):
    if (!($product = $features['TL-'.$sku] ?? null)) continue; ?>
    <div class="campaign-slot campaign-<?= $sku ?>">
        <a class="campaign-print" href="/product/<?= e($product['slug']) ?>" aria-label="<?= e('Xem đĩa '.$product['name'].' '.implode(' / ',$labels($product))) ?>">
            <span class="campaign-platform"><?= e(implode(' · ',$labels($product))) ?></span>
            <img class="campaign-keyart" src="/art/<?= $sku ?>.jpg" alt="">
            <span class="campaign-buy"><strong><?= e($product['name']) ?></strong><small><?php if ($product['price'] && $product['sale_percent']): ?><del><?= money($product['original_price']) ?></del> <?= saleBadge($product['sale_percent']) ?> <?php endif ?><?= $product['price'] ? 'Từ '.money($product['price']) : 'Hết hàng' ?> <span aria-hidden="true">↗</span></small></span>
        </a>
    </div>
<?php endforeach ?>
</section>
<?php require_once __DIR__.'/genre-icon.php'; ?>
<section class="browse-genre">
<h2>Khám phá theo thể loại</h2>
<div>
<?php foreach (rows("SELECT t.slug,t.name,COUNT(DISTINCT g.id) n FROM genres t JOIN game_genres gg ON t.id=gg.genre_id JOIN games g ON g.id=gg.game_id WHERE g.active=1 GROUP BY t.id,t.slug,t.name ORDER BY n DESC,t.name") as $genre): ?>
<a href="/product-tag/<?= e($genre['slug']) ?>"><?= genreIcon($genre['slug']) ?><span><?= e($genre['name']) ?></span><small><?= $genre['n'] ?></small></a>
<?php endforeach ?>
<a class="all-genres" href="/shop">Tất cả game <span aria-hidden="true">↗</span></a>
</div>
</section>
<?php else:

$params = array_filter($catalogFilters, static fn($value) => $value !== '' && $value !== []);
if (count($selectedGenres) === 1) $params['the-loai'] = $selectedGenres[0];
$query = '?'.preg_replace('/the-loai%5B\d+%5D=/', 'the-loai%5B%5D=', http_build_query($params+['orderby'=>$sort]));
$pageLink = static fn($n) => $base.($n > 1 ? '/page/'.$n : '').$query;
require_once __DIR__.'/genre-icon.php';
$editions = [];
if ($games) {
    $ids = array_column($games,'id');
    $marks = implode(',',array_fill(0,count($ids),'?'));
    $conditions = implode(' AND ',array_merge(["v.game_id IN ($marks)"],$offer));
    foreach (rows("SELECT v.game_id,v.platform,v.quality,v.price original_price,$unit price,v.stock FROM variants v JOIN games g ON g.id=v.game_id WHERE $conditions
        ORDER BY v.platform,v.price",array_merge($ids,$offerArgs)) as $version) {
        $editions[$version['game_id']][] = $version;
    }
}
?>
<section class="page shop-list">
<header class="shop-hero">
    <div><a href="/">Trang chủ</a> <span aria-hidden="true">/</span> <a href="/shop">Kho game</a></div>
    <h1><?= e($title) ?> <small><?= $total ?> game</small></h1>
</header>
<div class="shop-layout">
<details class="shop-filter" open>
    <summary><i class="sliders" aria-hidden="true"></i>Bộ lọc</summary>
    <?php require __DIR__.'/shop-filter.php'; ?>
</details>
<div class="shop-results">
<div class="shop-tools">
    <nav class="shop-systems" aria-label="Lọc kho theo hệ máy">
    <?php foreach ($systems as $key=>$label):
        $bySystem=$params;
        if ($key==='') unset($bySystem['may']); else $bySystem['may']=$key;
        $bySystem['orderby']=$sort; ?>
        <a href="/shop?<?= e(http_build_query($bySystem)) ?>" <?= $catalogFilters['may']===$key?'aria-current="true"':'' ?>><?= e($label) ?></a>
    <?php endforeach ?>
    </nav>
    <form method="get" action="<?= e($base) ?>">
        <?php foreach ($params as $key=>$values): foreach ((array)$values as $value): ?>
        <input type="hidden" name="<?= e($key).(is_array($values) ? '[]' : '') ?>" value="<?= e($value) ?>">
        <?php endforeach; endforeach ?>
        <select name="orderby" aria-label="Sắp xếp game" onchange="this.form.submit()">
            <?php foreach ($sorts as $key=>[$label]): ?>
            <option value="<?= $key ?>" <?= $key === $sort ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach ?>
        </select>
        <noscript><button>Sắp xếp</button></noscript>
    </form>
    <div class="shop-views" role="group" aria-label="Kiểu hiển thị" hidden>
        <button type="button" data-mode="grid" aria-label="Dạng lưới" title="Dạng lưới" aria-pressed="true"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/></svg></button>
        <button type="button" data-mode="list" aria-label="Danh sách giá từng phiên bản" title="Xem giá từng phiên bản" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h1m4 0h11M4 12h1m4 0h11M4 19h1m4 0h11"/></svg></button>
    </div>
</div>
<?php if ($params):
    $names = array_column($shopGenres,'name','slug');
?>
<nav class="active-filters" aria-label="Bộ lọc đang dùng">
<?php foreach ($params as $key=>$values): foreach ((array)$values as $i=>$value):
    $rest=$params;
    if (is_array($values)) unset($rest[$key][$i]); else unset($rest[$key]);
    $label=match ($key) {
        'the-loai'=>$names[$value] ?? $value, 'may'=>$systems[$value] ?? $value,
        'gia-tu'=>'Từ '.money($value), 'gia-den'=>'Đến '.money($value), default=>'“'.$value.'”'
    }; ?>
    <a href="/shop?<?= e(http_build_query($rest+['orderby'=>$sort])) ?>" aria-label="Bỏ <?= e($label) ?>"><?= e($label) ?> ×</a>
<?php endforeach; endforeach ?>
<a href="/shop">Xóa tất cả</a>
</nav>
<?php endif ?>
<?php if (!$total): ?>
<div class="shop-empty">
    <?= genreIcon('all') ?>
    <h2>Chưa tìm thấy game phù hợp</h2>
    <p>Thử đổi tên game hoặc bỏ bớt điều kiện lọc.</p>
    <a href="/shop">Xem toàn bộ kho game →</a>
</div>
<?php else: ?>
<?php require __DIR__.'/game-grid.php'; ?>
<?php if ($pages > 1): ?>
<p class="shop-range"><?= ($offset+1).'–'.($offset+count($games))." trong $total game" ?></p>
<nav class="shop-pages" aria-label="Phân trang">
    <?php if ($page > 1): ?><a href="<?= e($pageLink($page-1)) ?>" aria-label="Trang trước">←</a><?php endif ?>
    <?php for ($n=1; $n <= $pages; ++$n): ?>
    <a href="<?= e($pageLink($n)) ?>" aria-label="Trang <?= $n ?>" <?= abs($page-$n)>1 && $n!==1 && $n!==$pages ? 'class="far-page"' : '' ?> <?= $n === $page ? 'aria-current="page"' : '' ?>><?= $n ?></a>
    <?php endfor ?>
    <?php if ($page < $pages): ?><a href="<?= e($pageLink($page+1)) ?>" aria-label="Trang sau">→</a><?php endif ?>
</nav>
<?php endif ?>
<?php endif ?>
</div>
</div>
<script>
(() => {
    const filter = document.querySelector('.shop-filter');
    const narrow = matchMedia('(max-width: 920px)');
    const adapt = () => filter.open = !narrow.matches;
    adapt();
    narrow.addEventListener('change',adapt);
    const views = document.querySelector('.shop-views');
    const results = document.querySelector('.shop-results');
    if (!results.querySelector('.catalog')) return;
    views.hidden = false;
    function switchView(mode) {
        results.classList.toggle('price-list',mode==='list');
        for (const button of views.children) button.setAttribute('aria-pressed',String(button.dataset.mode===mode));
    }
    try { if (sessionStorage.getItem('shop-view')==='list') switchView('list'); } catch {}
    for (const button of views.children) button.onclick = () => {
        switchView(button.dataset.mode);
        try { sessionStorage.setItem('shop-view',button.dataset.mode); } catch {}
    };
})();
</script>
</section>
<?php endif ?>
