<?php
$tabs = ['admin'=>'Tổng quan','sales'=>'Thống kê','products'=>'Sản phẩm','orders'=>'Đơn hàng','customers'=>'Khách hàng','genres'=>'Thể loại','coupons'=>'Ưu đãi','reviews'=>'Đánh giá'];
$section = $path === '/admin/product' ? 'products' : basename($path);
$heading = $path === '/admin/product' ? ((int)($_GET['id'] ?? 0) ? 'Sửa sản phẩm':'Thêm sản phẩm') : ($tabs[$section] ?? 'Không tìm thấy trang');
$icons = [
    'admin'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
    'sales'=>'M3 3v18h18M8 16v-4m5 4V5m5 11V9',
    'products'=>'M12 2l10 5v10l-10 5-10-5V7zM2 7l10 5 10-5M12 12v10M7 4.5l10 5',
    'orders'=>'M4 7h16l1 14H3zM8 10V6a4 4 0 0 1 8 0v4',
    'customers'=>'M15 21v-2a6 5 0 0 0-12 0v2M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0M17 4a4 4 0 0 1 0 7m1 4q4 1 4 6',
    'genres'=>'M3 3h9l10 10-9 9L3 12zM8 8h.1',
    'coupons'=>'M2 5h20v4a3 3 0 0 0 0 6v4H2v-4a3 3 0 0 0 0-6zM15 5v2m0 4v2m0 4v2',
    'reviews'=>'M12 2l3 6.6 7 .8-5.2 5 1.5 7-6.3-3.6-6.3 3.6 1.5-7-5.2-5 7-.8z',
    'exit'=>'M10 3H4v18h6m-1-9h12m-5-5 5 5-5 5',
    'shop'=>'M14 3h7v7M21 3 10 14M10 5H4v15h15v-6',
    'plus'=>'M12 4v16M4 12h16',
];
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($heading) ?> · Quản trị Trạm Lưu</title>
<?php foreach (['admin','admin-'.$section] as $sheet):
    if ($sheet !== 'admin' && !in_array($section,['products','orders','customers','sales'],true)) continue; ?>
<link rel="stylesheet" href="/<?= $sheet ?>.css?v=<?= filemtime(__DIR__.'/../public/'.$sheet.'.css') ?>">
<?php endforeach ?>
<?php if ($section==='sales'): ?>
<script defer src="/admin-sales.js?v=<?= filemtime(__DIR__.'/../public/admin-sales.js') ?>"></script>
<?php endif ?>
<?php if ($section==='orders'): ?>
<link rel="stylesheet" href="/order-steps.css?v=<?= filemtime(__DIR__.'/../public/order-steps.css') ?>">
<?php endif ?>
</head>
<body class="tl-admin">
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
<?php foreach ($icons as $key=>$d): ?><symbol viewBox="0 0 24 24" id="<?= $key ?>"><path d="<?= $d ?>"/></symbol><?php endforeach ?>
</svg>
<aside>
<a class="logo" href="/admin"><svg viewBox="0 0 24 24"><path fill="currentColor" stroke="none" fill-rule="evenodd" d="M1 1h6v7h7V1h4l5 5v17H1zM4 13v7h16v-7z"/></svg>Trạm Lưu</a>
<nav aria-label="Quản trị">
<?php foreach ($tabs as $key=>$label): ?>
<a href="<?= $key==='admin'?'/admin':'/admin/'.$key ?>" <?= $section===$key?'aria-current="page"':'' ?>><svg aria-hidden="true"><use href="#<?= $key ?>"/></svg><?= $label ?></a>
<?php endforeach ?>
</nav>
<div class="tools">
<a href="/"><svg aria-hidden="true"><use href="#shop"/></svg>Cửa hàng</a>
<form method="post" action="/logout"><?= csrf() ?><button><svg aria-hidden="true"><use href="#exit"/></svg>Đăng xuất</button></form>
</div>
</aside>
<main>
<?php if (isset($_SESSION['message'])): ?>
<p role="status"><?= e($_SESSION['message']) ?></p>
<?php unset($_SESSION['message']); endif ?>
<header class="<?= $path==='/admin'?'hero':'' ?>">
<div><small>QUẢN TRỊ &nbsp; / &nbsp; <?= date('d.m.Y') ?></small>
<h1><?= e($heading) ?></h1></div>
<?php if (in_array($path,['/admin','/admin/products'],true)): ?>
<a class="add" href="/admin/product"><svg aria-hidden="true"><use href="#plus"/></svg>Thêm sản phẩm</a>
<?php elseif ($path==='/admin/sales'): ?><a href="/admin/orders?status=completed">Đơn đã hoàn thành ↗</a>
<?php elseif ($path==='/admin/product'): ?><a href="/admin/products">← Danh sách sản phẩm</a><?php endif ?>
</header>
<?= $content ?>
</main>
</body>
</html>
