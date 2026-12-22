<?php
require_once __DIR__.'/member-actions.php';
$field = static fn($key) => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($path === '/logout' || $path === '/admin/logout') {
    if ($post) {
        $_SESSION = ['csrf'=>bin2hex(random_bytes(32)), 'cart'=>[]];
        session_regenerate_id(true);
        flash('Bạn đã đăng xuất.');
    }
    redirect('/');
}
if (!empty($_SESSION['tl_admin'])) {
    if (isset($_GET['next'])) {
        flash('Bạn đang dùng tài khoản quản trị. Hãy đăng xuất và dùng tài khoản khách hàng để tiếp tục.');
        redirect('/');
    }
    redirect('/admin');
}
$account = $_SESSION['customer'] ?? null;
if ($account && $path !== '/my-account') redirect('/my-account');
if (!$account && $path === '/my-account') redirect('/login');
if ($account):
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['partial'] ?? '') === 'orders') {
        header('Cache-Control: private, no-store');
        require __DIR__.'/order-history.php';
        exit;
    }
    $action = $post ? $field('action') : '';
    $editName = $action==='profile' ? trim($field('name')) : $account['name'];
    $editEmail = $action==='profile' ? strtolower(trim($field('email'))) : $account['email'];
    require_once __DIR__.'/delivery.php';
    $saved = savedDelivery($account);
    $delivery = $saved;
    if ($action==='profile') {
        foreach ($delivery as $key=>$value) {
            if (isset($_POST[$key])) $delivery[$key] = trim($field($key));
        }
        if (isset($_POST['city']) && !isset($_POST['ward'])) $delivery['ward'] = '';
    }
    $avatarSrc = !empty($account['has_avatar']) ? '/my-account/avatar' : '';
    $settingsError = '';
    if ($post) {
        try {
            $message = updateMember($account,$action,$editName,$editEmail,$delivery,$field);
            flash($message);
            redirect('/my-account');
        } catch (DomainException $ex) {
            $settingsError = $ex->getMessage();
        }
    }
    $title = 'Tài khoản của tôi';
    $counts = array_column(rows('SELECT v.platform,COUNT(DISTINCT g.id) n FROM games g
        JOIN variants v ON v.game_id=g.id WHERE g.active=1 GROUP BY v.platform'),'n','platform');
?>
<section class="page account member">
    <?php if (isset($_SESSION['message'])): ?>
        <p class="profile-message" role="status">✓ <?= e($_SESSION['message']) ?></p>
        <?php unset($_SESSION['message']); ?>
    <?php endif ?>
    <header class="profile">
        <button class="monogram" type="button" aria-haspopup="dialog" aria-controls="ms-avatar" aria-label="Thay ảnh đại diện" title="Thay ảnh đại diện">
            <?php if ($avatarSrc): ?><img src="<?= e($avatarSrc) ?>" alt="">
            <?php else: ?><?= e(memberInitials($account['name'])) ?><?php endif ?>
            <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h4l2-3h6l2 3h4v13H3z"/><circle cx="12" cy="13" r="4"/></svg></span>
        </button>
        <div class="identity">
            <p>Tài khoản của tôi</p>
            <h1><?= e($account['name']) ?></h1>
            <div><?= e($account['email']) ?></div>
        </div>
        <div class="profile-actions">
            <button type="button" aria-haspopup="dialog" aria-controls="ms-profile">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 16 16 4l4 4L8 20H4zM13 7l4 4M12 20h8"/></svg>Sửa hồ sơ
            </button>
            <button type="button" aria-haspopup="dialog" aria-controls="ms-password">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 10h14v11H5zM8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg>Đổi mật khẩu
            </button>
        </div>
        <form method="post" action="/logout"><?= csrf() ?><button>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H4v16h6m-1-8h12m-5-5 5 5-5 5"/></svg>Đăng xuất
        </button></form>
    </header>
    <?php require __DIR__.'/order-history.php'; ?>
    <script defer src="/order-history.js?v=<?= filemtime(__DIR__.'/../public/order-history.js') ?>"></script>
    <aside class="member-side">
    <?php
        $address = implode(', ',array_filter([$saved['address_1'],$saved['ward'],$saved['city']],'strlen'));
    ?>
    <section class="member-shipping">
        <h2><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>Địa chỉ giao hàng</h2>
        <?php if ($address || $saved['phone']): ?>
            <strong><?= e($account['name']) ?></strong>
            <?php if ($saved['phone']): ?><div><?= e($saved['phone']) ?></div><?php endif ?>
            <p><?= $address ? e($address) : 'Chưa có địa chỉ giao hàng.' ?></p>
        <?php else: ?>
            <p>Lưu số điện thoại và địa chỉ để tự động điền khi thanh toán.</p>
        <?php endif ?>
        <button type="button" aria-controls="ms-profile" aria-haspopup="dialog" data-delivery>
            <?= $address ? 'Sửa địa chỉ' : 'Thêm địa chỉ' ?> <span aria-hidden="true">→</span>
        </button>
    </section>
    <nav class="console-list" aria-label="Chọn hệ máy">
        <h2>Game theo hệ máy</h2>
        <?php foreach (['ps5','ps4','switch'] as $key): ?>
        <a href="/product-category/<?= $key ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <?php if ($key==='switch'): ?>
                <rect x="3" y="2" width="18" height="20" rx="5"/><path d="M12 2v20"/><circle cx="7.5" cy="8" r="1.5"/><circle cx="16.5" cy="15" r="1.5"/>
                <?php else: ?>
                <path d="M8 5h8q4 0 5 5l1 7q0 4-3 2l-4-4H9l-4 4q-3 2-3-2l1-7q1-5 5-5ZM6 10h4M8 8v4m7-1h.2m2-2h.2"/>
                <?php endif ?>
            </svg>
            <span><?= platformName($key) ?><small><?= (int)($counts[$key] ?? 0) ?> game</small></span>
            <span aria-hidden="true">↗</span>
        </a>
        <?php endforeach ?>
    </nav>
    </aside>
    <?php require __DIR__.'/member-settings.php'; ?>
</section>
<?php
    return;
endif;

$register = $path === '/register';
// Keep the same destination across login and registration. Never redirect to a supplied URL.
$next = $_GET['next'] ?? '';
$gameId = filter_var($_GET['game'] ?? null,FILTER_VALIDATE_INT);
$target = null;
$context = '';
$params = [];
if ($next === 'checkout') {
    $target = '/checkout';
    $context = 'Tiếp tục thanh toán với các sản phẩm và mã ưu đãi đã chọn.';
    $params = ['next'=>$next];
} elseif ($next === 'favorites' || $next === 'review') {
    $intentGame = $gameId && ($next === 'review' || $gameId === ($_SESSION['pending_favorite'] ?? null))
        ? one('SELECT id,slug,name FROM games WHERE id=? AND active=1',[$gameId]) : null;
    if ($next === 'favorites') {
        $target = '/favorites';
        $context = $intentGame ? 'Lưu '.$intentGame['name'].' vào danh sách yêu thích của bạn.' : 'Xem danh sách game yêu thích của bạn.';
    } elseif ($intentGame) {
        $target = '/product/'.rawurlencode($intentGame['slug']).'#reviews';
        $context = 'Đăng nhập bằng tài khoản có đơn hàng đã hoàn thành để đánh giá '.$intentGame['name'].'.';
    }
    if ($target) $params = ['next'=>$next];
    if ($intentGame) $params['game'] = $gameId;
}
$suffix = $params ? '?'.http_build_query($params) : '';
$title = $register ? 'Đăng ký' : 'Đăng nhập';
$error = '';
$name = trim($field('name'));
$identifier = trim($field('email'));
$email = strtolower($identifier);
if ($post) {
    $password = $field('password');
    $admin = !$register && $identifier === 'admin';
    if (!$register) {
        $account = $admin ? null : one('SELECT id,name,email,password_hash,auth_version,is_locked FROM customers WHERE email=?',[$email]);
        $hash = $admin ? adminHash() : ($account['password_hash'] ?? null);
        if (!$hash || strlen($password)>72 || str_contains($password,"\0") || !password_verify($password,$hash)) {
            $error = 'Tài khoản hoặc mật khẩu chưa đúng.';
        } elseif (!empty($account['is_locked'])) {
            $error = 'Tài khoản đang bị khóa. Vui lòng liên hệ cửa hàng.';
        }
    } elseif (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190) {
        $error = 'Hãy nhập địa chỉ email hợp lệ.';
    } else {
        if ($name === '' || mb_strlen($name)>120) {
            $error = 'Hãy nhập họ tên tối đa 120 ký tự.';
        } elseif (($error = passwordProblem($password,$field('confirm'))) === '') {
            try {
                run('INSERT INTO customers(name,email,password_hash) VALUES(?,?,?)',
                    [$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
                $account = ['id'=>(int)db()->lastInsertId(),'name'=>$name,'email'=>$email];
            } catch (PDOException $ex) {
                if (($ex->errorInfo[1] ?? null) !== 1062) throw $ex;
                $error = 'Email này đã đăng ký. Hãy đăng nhập bằng tài khoản hiện có.';
            }
        }
    }
    if ($error === '' && ($admin || $account)) {
        if (!$admin && $next === 'favorites' && $intentGame) saveFavorite((int)$account['id'],$gameId);
        session_regenerate_id(true);
        $_SESSION = ['csrf'=>bin2hex(random_bytes(32)),'cart'=>$_SESSION['cart']]
            + array_intersect_key($_SESSION,['coupon'=>true,'selected'=>true,'guest_orders'=>true]);
        if ($admin) {
            $_SESSION['tl_admin'] = true;
            redirect('/admin');
        }
        unset($account['password_hash']);
        $_SESSION['customer'] = $account;
        flash($register ? 'Đã tạo tài khoản.' : 'Đăng nhập thành công.');
        redirect($target ?? ($_SESSION['cart'] ? '/cart' : '/my-account'));
    }
}
?>
<section class="page account">
    <form class="auth-form" method="post">
        <?= csrf() ?>
        <h1><?= $title ?></h1>
        <?php if ($context): ?><p><?= e($context) ?></p><?php endif ?>
        <?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif ?>
        <?php if ($register): ?>
            <label>Họ và tên<input name="name" autocomplete="name" maxlength="120" value="<?= e($name) ?>" required></label>
        <?php endif ?>
        <label><?= $register ? 'Email' : 'Email hoặc tên đăng nhập' ?>
            <input name="email" type="<?= $register ? 'email' : 'text' ?>" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="190" value="<?= e($identifier) ?>" required>
        </label>
        <label>Mật khẩu<input type="password" name="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required></label>
        <?php if ($register): ?>
            <small>Dùng ít nhất 8 ký tự.</small>
            <label>Nhập lại mật khẩu<input name="confirm" type="password" autocomplete="new-password" required></label>
        <?php endif ?>
        <button><?= $title ?></button>
        <?php if ($register): ?>
            <p>Đã có tài khoản? <a href="/login<?= e($suffix) ?>">Đăng nhập</a></p>
        <?php else: ?>
            <p>Chưa có tài khoản? <a href="/register<?= e($suffix) ?>">Đăng ký</a></p>
        <?php endif ?>
    </form>
</section>
