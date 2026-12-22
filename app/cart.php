<?php
$checkout = $path === '/checkout';
$customerId = $_SESSION['customer']['id'] ?? null;
if ($checkout && !$customerId) redirect('/login?next=checkout');
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$field = static fn(string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
$shippingFee = 25000;
$error = '';
$order = null;

if (preg_match('~^/checkout/order-received/([1-9][0-9]*)$~D', $path, $match)) {
    header('Cache-Control: private, no-store');
    header('Referrer-Policy: no-referrer');
    $key = $_GET['key'] ?? '';
    $order = is_string($key) && preg_match('/^[a-f0-9]{32}$/D', $key)
        ? one('SELECT * FROM orders WHERE id=? AND token=? AND (customer_id IS NULL OR customer_id=?)',
            [$match[1], $key, $customerId]) : null;
    if (!$order) {
        http_response_code(404);
        $title = 'Không tìm thấy đơn hàng';
        echo '<section class="page"><h1>'.$title.'</h1><a href="/">Về trang chủ</a></section>';
        return;
    }
    require_once __DIR__.'/order-flow.php';
    if ($post && $field('action') === 'report_transfer') {
        $reported = ownsOrder($order) && run("UPDATE orders SET status='qr_review'
            WHERE id=? AND token=? AND payment_method='qr_demo' AND qr_paid_at IS NULL AND status='qr_wait'",
            [$order['id'],$key]) === 1;
        flash($reported ? 'Đã gửi thông báo chuyển khoản mô phỏng. Cửa hàng sẽ kiểm tra đơn.' :
            'Không thể báo chuyển khoản. Vui lòng kiểm tra lại đơn hàng và phiên đăng nhập.');
        redirect($path.'?key='.$key);
    }
    if ($post && $field('action') === 'cancel_order') {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            changeOrderStatus((int)$order['id'],$field('previous'),'cancelled',$key);
            $pdo->commit();
            flash('Đã hủy đơn hàng #'.$order['id'].'.');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if (!$ex instanceof DomainException) error_log($ex->getMessage());
            flash($ex instanceof DomainException ? $ex->getMessage() : 'Chưa thể hủy đơn hàng. Vui lòng thử lại.');
        }
        redirect($path.'?key='.$key);
    }
    $title = $order['status']==='processing' ? 'Đã nhận đơn hàng' : 'Đơn hàng #'.$order['id'];
    $items = rows('SELECT oi.*,g.image FROM order_items oi
        LEFT JOIN variants v ON v.id=oi.variant_id
        LEFT JOIN games g ON g.id=v.game_id
        WHERE oi.order_id=? ORDER BY oi.id', [$order['id']]);
    $shipping = (int)$order['shipping'];
    $total = (int)$order['total'];
    $discount = (int)$order['discount'];
    $code = $order['coupon'];
    $statuses = require __DIR__.'/order-states.php';
} else {
    $title = $checkout ? 'Thanh toán' : 'Giỏ hàng';
    $cart = $_SESSION['cart'] ?? [];
    $token = $field('checkout_token');
    $receipt = static function ($id, string $key): never {
        redirect("/checkout/order-received/$id?key=$key");
    };
    // A repeated submission can arrive after the original request emptied the cart.
    if ($checkout && $post && preg_match('/^[a-f0-9]{32}$/D', $token)) {
        $existing = one('SELECT id FROM orders WHERE token=?', [$token]);
        if ($existing) $receipt($existing['id'], $token);
    }
    $loadItems = static function (array $cart, bool $lock = false): array {
        if (!$cart) return [];
        $marks = implode(',', array_fill(0, count($cart), '?'));
        $unit = UNIT_PRICE_SQL;
        $list = rows("SELECT v.id AS variant_id,v.platform,v.quality,v.price original_price,g.sale_percent,$unit price,v.stock,g.slug,g.name,g.image,g.active
            FROM variants v JOIN games g ON g.id=v.game_id WHERE v.id IN ($marks)
            ORDER BY v.id".($lock ? ' FOR UPDATE' : ''), array_keys($cart));
        foreach ($list as &$line) $line['quantity'] = $cart[$line['variant_id']];
        return $list;
    };
    $autoSave = $post && !$checkout && $field('autosave') === '1';
    $reply = static function (array $data, int $status = 200): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    };
    $items = $loadItems($cart);
    $byId = array_column($items, null, 'variant_id');
    if (count($items) !== count($cart)) {
        if ($autoSave) $reply(['error'=>'Sản phẩm đã thay đổi. Hãy tải lại giỏ hàng.'],409);
        $_SESSION['cart'] = $cart = array_intersect_key($cart, $byId);
        flash('Đã bỏ sản phẩm không còn tồn tại khỏi giỏ hàng.');
        redirect('/cart');
    }
    if ($post && !$checkout) {
        if (!$autoSave && $field('apply_coupon')) {
            $entered = $field('coupon_code');
            $code = strtoupper($entered);
            $matchCode = $code === '' ? null : one('SELECT active FROM coupons WHERE code=?',[$code]);
            if (empty($matchCode['active'])) {
                $message = $code === '' ? 'Vui lòng nhập mã giảm giá.'
                    : ($matchCode ? "Mã giảm giá “{$entered}” đã ngừng sử dụng." : "Không tìm thấy mã giảm giá “{$entered}”.");
                if ($field('inline_coupon')) $reply(['error'=>$message],422);
                flash($message);
                redirect('/cart');
            }
        }
        $selected = is_array($_POST['selected'] ?? null) ? $_POST['selected'] : [];
        $proceed = !$autoSave && $field('proceed') === '1';
        $remove = $autoSave ? '' : $field('remove_item');
        if ($autoSave && $field('cart_ids') !== implode(',',array_keys($byId))) {
            $reply(['error'=>'Giỏ hàng đã thay đổi. Hãy tải lại trang.'],409);
        }
        if ($remove !== '') unset($cart[$remove]);
        foreach ($cart as $id => $oldQty) {
            $raw = $_POST['cart'][$id]['qty'] ?? null;
            if ($raw === null) continue;
            $qty = filter_var($raw, FILTER_VALIDATE_INT, ['options'=>['min_range'=>$autoSave ? 1 : 0]]);
            if ($qty === false || ($qty && (!$byId[$id]['active'] || $qty > $byId[$id]['stock']))) {
                // An unavailable second item must not prevent removing the first.
                if ($remove !== '' || (!isset($selected[$id]) && (!$autoSave || $qty === $oldQty))) continue;
                if ($autoSave) $reply(['error'=>'Số lượng không hợp lệ hoặc vượt quá tồn kho.'],422);
                flash('Số lượng không hợp lệ hoặc vượt quá tồn kho. Giỏ hàng chưa được cập nhật.');
                redirect('/cart');
            }
            if ($qty) $cart[$id] = $qty;
            else unset($cart[$id]);
        }
        $_SESSION['cart'] = $cart;
        $_SESSION['selected'] = array_intersect_key($selected, $cart);
        unset($_SESSION['checkout_quote']);
        if ($autoSave) $reply(['saved'=>true,'count'=>array_sum($cart),
            'priceChanged'=>$field('cart_prices') !== implode(',',array_column($items,'price'))]);
        if (!$cart || $field('remove_coupon')) unset($_SESSION['coupon']);
        if ($cart && $field('apply_coupon')) {
            $_SESSION['coupon'] = $code;
            flash('Đã áp dụng mã ưu đãi.');
            if ($field('inline_coupon')) $reply(['applied'=>true]);
            redirect('/cart');
        }
        if ($proceed) {
            if ($_SESSION['selected']) redirect('/checkout');
            flash('Hãy chọn ít nhất một sản phẩm để thanh toán.');
            redirect('/cart');
        }
        flash($remove !== '' ? 'Đã xóa sản phẩm khỏi giỏ hàng.' : 'Đã cập nhật giỏ hàng.');
        redirect('/cart');
    }
    if (!$items && $checkout) redirect('/cart');
    $available = static fn(array $line): bool => $line['active'] && $line['quantity'] > 0 && $line['quantity'] <= $line['stock'];
    // Use the current cart quantities, never the quantities from an earlier selection.
    $selected = array_intersect_key($cart, $_SESSION['selected'] ?? array_filter($byId, $available));
    if ($checkout) {
        $cart = $selected;
        $items = array_values(array_intersect_key($byId, $cart));
        if (!$cart || count(array_filter($items, $available)) !== count($cart)) {
            flash($cart ? 'Tồn kho đã thay đổi. Vui lòng điều chỉnh giỏ hàng.' : 'Hãy chọn sản phẩm để thanh toán.');
            redirect('/cart');
        }
    } else {
        $selected = array_intersect_key($selected, array_filter($byId, $available));
    }
    $shipping = $selected ? $shippingFee : 0;
    $total = $shipping;
    foreach ($selected as $id=>$qty) $total += (int)$byId[$id]['price'] * $qty;
    $code = $_SESSION['coupon'] ?? '';
    $couponSql = 'SELECT amount,percent_off FROM coupons WHERE active=1 AND code=?';
    $coupon = $code !== '' ? one($couponSql,[$code]) : null;
    $discount = 0;
    if ($coupon) {
        $subtotal = $total-$shipping;
        $discount = $coupon['percent_off'] ? (int)round($subtotal*$coupon['amount']/100) : min($subtotal,$coupon['amount']);
        $total -= $discount;
    } elseif ($code !== '') {
        unset($_SESSION['coupon']);
        flash('Mã ưu đãi đã ngừng sử dụng. Vui lòng kiểm tra lại tổng tiền.');
        redirect('/cart');
    }

    if ($checkout) {
        require_once __DIR__.'/delivery.php';
        $defaults = [];
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && $customerId !== null) {
            $parts = preg_split('/\s+/u', trim($_SESSION['customer']['name'] ?? ''));
            $defaults['first_name'] = array_pop($parts);
            $defaults['last_name'] = implode(' ', $parts);
            $defaults['email'] = $_SESSION['customer']['email'] ?? '';
            $defaults += savedDelivery($_SESSION['customer']);
        }
        $signature = static fn(array $lines): string => hash('sha256', serialize(array_map(
            static fn($i) => [$i['variant_id'],$i['quantity'],$i['price'],$i['original_price'],$i['sale_percent'],$i['name'],$i['platform'],$i['quality']], $lines)));
        $quote = $signature($items).'|'.$code.'|'.$total;
        if (($_SESSION['checkout_quote'] ?? '') !== $quote) {
            $_SESSION['checkout_quote'] = $quote;
            $_SESSION['checkout_token'] = bin2hex(random_bytes(16));
        }
        $customer = trim($field('billing_last_name').' '.$field('billing_first_name'));
        $phone = $field('billing_phone');
        $email = $field('billing_email');
        $location = [];
        foreach (['address_1','ward','city'] as $key) $location[$key] = $defaults[$key] ?? $field('billing_'.$key);
        $address = implode(', ', $location);
        $note = $field('order_comments');
        $method = isset($_POST['payment_method']) ? $field('payment_method') : 'cod';
        if ($post) {
            if (!hash_equals($_SESSION['checkout_token'], $token)) {
                $error = 'Giỏ hàng hoặc giá đã thay đổi. Vui lòng kiểm tra lại trước khi đặt hàng.';
            } elseif (!in_array($method,['cod','qr_demo'],true)) {
                $error = 'Vui lòng chọn phương thức thanh toán hợp lệ.';
            } elseif (!$customer || !$field('billing_address_1') || !$field('billing_city')) {
                $error = 'Vui lòng nhập họ tên và địa chỉ giao hàng đầy đủ.';
            } elseif (!validWard($location['city'],$location['ward'])) {
                $error = 'Vui lòng chọn phường/xã thuộc tỉnh/thành phố giao hàng.';
            } elseif (!validDeliveryPhone($phone)) {
                $error = 'Vui lòng nhập số điện thoại Việt Nam hợp lệ.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Vui lòng kiểm tra địa chỉ email.';
            } elseif (mb_strlen($customer)>150 || mb_strlen($address)>255 || mb_strlen($note)>1000 || strlen($email)>190) {
                $error = 'Thông tin giao hàng quá dài. Vui lòng rút gọn.';
            } else {
                $pdo = db();
                try {
                    $pdo->beginTransaction();
                    $locked = $loadItems($cart, true);
                    if ($coupon && one($couponSql.' FOR UPDATE',[$code]) !== $coupon) {
                        throw new DomainException('Ưu đãi vừa thay đổi. Vui lòng kiểm tra lại giỏ hàng.');
                    }
                    if ($signature($locked) !== $signature($items) || count(array_filter($locked, $available)) !== count($cart)) {
                        throw new DomainException('Giá hoặc tồn kho đã thay đổi. Vui lòng kiểm tra lại giỏ hàng.');
                    }
                    run("INSERT INTO orders (token,customer_id,customer,email,phone,address,note,shipping,total,coupon,discount,payment_method,status,created_at)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())", [$token,$customerId,$customer,$email,$phone,$address,$note,$shipping,$total,$code,$discount,$method,$method==='qr_demo'?'qr_wait':'processing']);
                    $orderId = $pdo->lastInsertId();
                    foreach ($locked as $item) {
                        $qty = $item['quantity'];
                        if (run('UPDATE variants SET stock=stock-? WHERE id=? AND stock>=?', [$qty,$item['variant_id'],$qty]) !== 1) {
                            throw new DomainException('Không đủ hàng. Vui lòng cập nhật giỏ hàng.');
                        }
                        run('INSERT INTO order_items (order_id,variant_id,name,platform,quality,price,original_price,sale_percent,quantity) VALUES (?,?,?,?,?,?,?,?,?)',
                            [$orderId,$item['variant_id'],$item['name'],$item['platform'],$item['quality'],$item['price'],$item['original_price'],$item['sale_percent'],$qty]);
                    }
                    $pdo->commit();
                } catch (Throwable $ex) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $existing = one('SELECT id FROM orders WHERE token=?', [$token]);
                    if (!$existing) {
                        if ($ex instanceof DomainException) {
                            flash($ex->getMessage());
                            redirect('/cart');
                        }
                        error_log('Checkout failed: '.$ex->getCode());
                        $error = 'Chưa thể đặt hàng. Vui lòng thử lại.';
                    } else $orderId = $existing['id'];
                }
                if (!$error) {
                    $_SESSION['cart'] = array_diff_key($_SESSION['cart'], $cart);
                    $_SESSION['selected'] = [];
                    unset($_SESSION['checkout_token'], $_SESSION['checkout_quote'], $_SESSION['coupon']);
                    $receipt($orderId, $token);
                }
            }
        }
    }
}
if (!$order) {
    require __DIR__.($checkout ? '/checkout.php' : '/basket.php');
    return;
}
require __DIR__.'/receipt.php';
