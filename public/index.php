<?php
ini_set('display_errors','0');
require __DIR__.'/../app/bootstrap.php';
$path = rtrim(explode('?',$_SERVER['REQUEST_URI'],2)[0],'/') ?: '/';
if ($path === '/index.php') $path = '/';
if (in_array($path,['/wp-admin','/wp-login.php'],true)) redirect('/admin');
if ($path === '/' && isset($_GET['s'])) redirect('/shop/?tu-khoa='.rawurlencode(is_string($_GET['s']) ? $_GET['s'] : ''));
$controller = match (true) {
    $path==='/favorites' => 'favorites',
    in_array($path,['/my-account','/login','/register','/logout','/admin/logout'],true) => 'account',
    $path==='/' || preg_match('~^/(shop|product-category|product-tag)(/|$)~',$path) => 'catalog',
    str_starts_with($path,'/product/') => 'product',
    $path==='/cart' || $path==='/checkout' || str_starts_with($path,'/checkout/order-received/') => 'cart',
    $path==='/admin' || str_starts_with($path,'/admin/') => 'admin',
    default => null
};
$title = 'Trạm Lưu';
ob_start();
try {
    if (isset($_SESSION['customer'])) {
        $member = one('SELECT id,name,email,phone,address_1,city,ward,auth_version,is_locked,avatar IS NOT NULL AS has_avatar FROM customers WHERE id=?',
            [$_SESSION['customer']['id']]);
        if (!$member || $member['is_locked'] || (int)$member['auth_version'] !== (int)($_SESSION['customer']['auth_version'] ?? 0)) {
            unset($_SESSION['customer']);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            flash(!empty($member['is_locked']) ? 'Tài khoản đang bị khóa. Vui lòng liên hệ cửa hàng.' : 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
            redirect('/login');
        }
        $_SESSION['customer'] = $member;
    }
    if ($path === '/my-account/avatar') {
        header('Cache-Control: private, no-store');
        if (empty($member['has_avatar'])) { http_response_code(404); exit; }
        $image = one('SELECT avatar FROM customers WHERE id=?',[$member['id']])['avatar'] ?? '';
        $type = getimagesizefromstring($image)['mime'] ?? '';
        if (!in_array($type,['image/png','image/jpeg','image/webp'],true)) { http_response_code(404); exit; }
        header('Content-Type: '.$type);
        echo $image;
        exit;
    }
    require_once __DIR__.'/../app/favorite-tools.php';
    if (in_array($controller,['catalog','product'],true) ||
        ($controller==='favorites' && $_SERVER['REQUEST_METHOD']!=='POST' && !isset($_GET['sync']))) {
        $favoriteIds = favoriteIds();
    }
    if ($controller) {
        require __DIR__.'/../app/'.$controller.'.php';
    } else {
        http_response_code(404);
        $title = 'Không tìm thấy trang';
        echo '<section class="page"><h1>'.e($title).'</h1><a href="/shop/">Xem kho game</a></section>';
    }
    $content = ob_get_clean();
    if ($controller === 'admin') {
        require __DIR__.'/../app/admin-layout.php';
        return;
    }
    $favoriteIds ??= favoriteIds();
    require __DIR__.'/../app/header.php';
    if (isset($_SESSION['message'])) {
        echo '<p class="notice" role="status">'.e($_SESSION['message']).'</p>';
        unset($_SESSION['message']);
    }
    echo $content;
    require __DIR__.'/../app/footer.php';
} catch (Throwable $error) {
    if (ob_get_level()) ob_end_clean();
    error_log($error->getMessage().' in '.$error->getFile().':'.$error->getLine());
    http_response_code(500);
    echo 'Chưa tải được trang. Vui lòng thử lại sau.';
}
