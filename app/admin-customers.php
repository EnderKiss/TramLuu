<?php
header('Cache-Control: private, no-store');
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,190) : '';
$state = in_array($_GET['state'] ?? '',['active','locked'],true) ? $_GET['state'] : '';
$page = max(1,(int)filter_var($_GET['page'] ?? 1,FILTER_VALIDATE_INT));
$url = static function(array $changes=[]) use ($q,$state,$page): string {
    $params = array_filter($changes + ['q'=>$q,'state'=>$state,'page'=>$page],static fn($v)=>$v!=='' && $v!==null);
    if (($params['page'] ?? 0)===1) unset($params['page']);
    return '/admin/customers'.($params ? '?'.http_build_query($params) : '');
};
$pager = static function(int $current,int $pages, array $extra=[]) use ($url) {
    if ($pages<2) return;
    $key = $extra ? 'history' : 'page'; ?>
    <div class="cm-pages">
        <?php if ($current>1): ?><a href="<?= e($url($extra+[$key=>$current-1])) ?>">← Trước</a><?php endif ?>
        <span>Trang <?= $current ?> / <?= $pages ?></span>
        <?php if ($current<$pages): ?><a href="<?= e($url($extra+[$key=>$current+1])) ?>">Sau →</a><?php endif ?>
    </div>
<?php };
$badge = static function($locked) { ?>
    <span class="cm-badge <?= $locked?'locked':'' ?>"><?= $locked?'Đã khóa':'Hoạt động' ?></span>
<?php };
$summary = "COUNT(*) n, COALESCE(SUM(CASE WHEN status='completed' THEN total ELSE 0 END),0) spent";
if (isset($_GET['id'])):
    $customer = (string)$id === $_GET['id'] ? one('SELECT id,name,email,phone,address_1,ward,city,created_at,is_locked,auth_version
        FROM customers WHERE id=?',[$id]) : null; ?>
    <a class="cm-back" href="<?= e($url()) ?>">← Danh sách khách hàng</a>
    <?php if (!$customer) { http_response_code(404); echo '<p>Không tìm thấy khách hàng.</p>'; return; }
    $locked = (bool)$customer['is_locked'];
    $actionLabel = $locked ? 'Mở khóa tài khoản' : 'Khóa tài khoản';
    $address = implode(', ',array_filter([$customer['address_1'],$customer['ward'],$customer['city']],'strlen'));
    $totals = one("SELECT $summary FROM orders WHERE customer_id=?",[$id]);
    $pages = max(1,(int)ceil($totals['n']/10));
    $historyPage = min($pages,max(1,(int)filter_var($_GET['history'] ?? 1,FILTER_VALIDATE_INT)));
    $offset = ($historyPage-1)*10;
    $orders = rows("SELECT id,status,total,created_at FROM orders WHERE customer_id=? ORDER BY id DESC LIMIT 10 OFFSET $offset",[$id]); ?>
    <div class="cm-detail">
        <section class="ad-card">
            <div class="cm-title"><b class="cm-avatar"><?= e(memberInitials($customer['name'])) ?></b><?php $badge($locked) ?></div>
            <h2><?= e($customer['name']) ?></h2>
            <small>#<?= $id ?> · Tham gia <?= date('d/m/Y',strtotime($customer['created_at'])) ?></small>
            <dl>
            <?php foreach (['Email'=>$customer['email'],'Số điện thoại'=>$customer['phone'],'Địa chỉ giao hàng'=>$address] as $label=>$value): ?>
                <dt><?= $label ?></dt><dd><?= e($value ?: 'Chưa cập nhật') ?></dd>
            <?php endforeach ?>
            </dl>
            <details class="cm-access">
                <summary><?= $actionLabel ?></summary>
                <form method="post">
                    <?= csrf() ?>
                    <input type="hidden" name="version" value="<?= (int)$customer['auth_version'] ?>">
                    <input type="hidden" name="lock" value="<?= $locked ? 0 : 1 ?>">
                    <p><?= $locked ? 'Khách có thể đăng nhập lại bằng mật khẩu hiện tại.' : 'Khách sẽ bị đăng xuất trên mọi thiết bị khi truy cập lại. Các đơn hàng vẫn được giữ nguyên.' ?></p>
                    <button name="confirmed" value="1" class="<?= $locked?'':'cm-lock' ?>"><?= $locked?'Xác nhận mở khóa':'Xác nhận khóa' ?></button>
                </form>
            </details>
        </section>
        <section class="ad-card">
            <h2>Lịch sử mua hàng <small><?= (int)$totals['n'] ?> đơn</small></h2>
            <div class="cm-spent">Tổng tiền đơn hoàn thành <strong><?= money($totals['spent']) ?></strong></div>
            <?php if (!$orders): ?><p>Chưa có đơn hàng gắn với tài khoản này.</p><?php endif ?>
            <?php foreach ($orders as $order): ?>
                <a class="cm-order" href="/admin/orders?id=<?= (int)$order['id'] ?>">
                    <div><b>Đơn #<?= (int)$order['id'] ?></b><small><?= date('H:i · d/m/Y',strtotime($order['created_at'])) ?></small></div>
                    <span><?= e($statuses[$order['status']] ?? $order['status']) ?></span>
                    <strong><?= money($order['total']) ?> ↗</strong>
                </a>
            <?php endforeach ?>
            <?php $pager($historyPage,$pages,['id'=>$id]) ?>
        </section>
    </div>
<?php else:
    $counts = one('SELECT COUNT(*) n,COUNT(CASE WHEN is_locked=1 THEN 1 END) locked FROM customers');
    $filters = $params = [];
    if ($state) {
        $filters[] = 'c.is_locked=?';
        $params[] = (int)($state==='locked');
    }
    if ($q !== '') {
        $filters[] = "(c.id=? OR LOCATE(?,c.name)>0 OR LOCATE(?,c.email)>0 OR LOCATE(?,REPLACE(REPLACE(REPLACE(c.phone,' ',''),'.',''),'-',''))>0)";
        $phone = preg_replace('/[ .-]/','',$q);
        array_push($params,preg_match('/^#?(\d+)$/D',$q,$match)?$match[1]:null,$q,$q,$phone !== '' ? $phone : null);
    }
    $where = $filters ? ' WHERE '.implode(' AND ',$filters) : '';
    $count = (int)one('SELECT COUNT(*) n FROM customers c'.$where,$params)['n'];
    $pages = max(1,(int)ceil($count/12));
    $page = min($pages,$page);
    $offset = ($page-1)*12;
    $customers = rows("SELECT c.id,c.name,c.email,c.phone,c.is_locked,c.created_at,
        COALESCE(o.n,0) n,COALESCE(o.spent,0) spent FROM customers c
        LEFT JOIN (SELECT customer_id,$summary FROM orders GROUP BY customer_id) o ON c.id=o.customer_id
        $where ORDER BY c.id DESC LIMIT 12 OFFSET $offset",$params); ?>
    <section class="ad-card cm-list">
        <form method="get" class="cm-find">
            <label>Tìm khách hàng<input type="search" name="q" maxlength="190" value="<?= e($q) ?>" placeholder="Tên, email, số điện thoại hoặc #ID"></label>
            <button>Tìm kiếm</button>
            <?php if ($state): ?><input type="hidden" name="state" value="<?= $state ?>"><?php endif ?>
            <?php if ($state || $q !== ''): ?><a href="/admin/customers">Xóa bộ lọc</a><?php endif ?>
        </form>
        <div class="cm-tabs">
            <?php foreach ([''=>['Tất cả',$counts['n']],'active'=>['Hoạt động',$counts['n']-$counts['locked']],'locked'=>['Đã khóa',$counts['locked']]] as $key=>[$text,$n]): ?>
                <a href="<?= e($url(['state'=>$key,'page'=>1])) ?>" <?= $key===$state?'aria-current="page"':'' ?>><?= $text ?> · <?= $n ?></a>
            <?php endforeach ?>
        </div>
        <?php if ($q!==''): ?><p><?= $count ?> kết quả cho “<?= e($q) ?>”</p><?php endif ?>
        <?php if (!$customers): ?><p><?= $counts['n']?'Không có khách hàng phù hợp.':'Chưa có tài khoản khách hàng.' ?></p>
        <?php else: ?>
        <div class="cm-row cm-head"><span>Khách hàng</span><span>Điện thoại</span><span>Ngày tham gia</span><span>Đơn hàng</span><span>Tiền đơn hoàn thành</span><span>Trạng thái</span></div>
        <?php foreach ($customers as $c): ?>
            <a class="cm-row" href="<?= e($url(['id'=>(int)$c['id'],'page'=>$page])) ?>">
                <div class="cm-name"><b class="cm-avatar"><?= e(memberInitials($c['name'])) ?></b>
                    <div><strong><?= e($c['name']) ?></strong><small>#<?= (int)$c['id'] ?> · <?= e($c['email']) ?></small></div>
                </div>
                <span><?= e($c['phone'] ?: 'Chưa có SĐT') ?></span>
                <span><i>Tham gia </i><?= date('d/m/Y',strtotime($c['created_at'])) ?></span>
                <span><?= (int)$c['n'] ?> đơn</span>
                <strong><i>Đã chi </i><?= money($c['spent']) ?></strong>
                <div><?php $badge($c['is_locked']) ?></div>
                <span class="cm-link">Chi tiết →</span>
            </a>
        <?php endforeach; endif ?>
        <?php $pager($page,$pages) ?>
    </section>
<?php endif ?>
