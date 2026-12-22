<section class="page basket checkout">
    <header class="basket-hero">
        <div><a href="/">Trang chủ</a><span aria-hidden="true">/</span><a href="/cart">Giỏ hàng</a></div>
        <h1>Thanh toán <small><?= (int)array_sum($cart) ?> đĩa</small></h1>
    </header>
    <?php if ($error): ?><p class="checkout-error" role="alert"><?= e($error) ?></p><?php endif ?>
    <form method="post" class="basket-layout">
        <?= csrf() ?>
        <input type="hidden" name="checkout_token" value="<?= e($_SESSION['checkout_token']) ?>">
        <div class="basket-items">
            <section>
                <h2><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 6 0 0 1 16 0v2z"/></svg>Người nhận hàng</h2>
                <div class="checkout-contact">
                <?php foreach ([
                    'last_name'=>['Họ và tên đệm','family-name','text',75],
                    'first_name'=>['Tên','given-name','text',75],
                    'phone'=>['Số điện thoại','tel','tel',20],
                    'email'=>['Địa chỉ email','email','email',190]
                ] as $key=>[$label,$auto,$type,$limit]): ?>
                    <label><?= $label ?> *<input required type="<?= $type ?>" autocomplete="<?= $auto ?>" maxlength="<?= $limit ?>"
                        name="billing_<?= $key ?>" value="<?= e($defaults[$key] ?? $field('billing_'.$key)) ?>"></label>
                <?php endforeach ?>
                </div>
            </section>
            <section>
                <h2><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>Địa chỉ giao hàng</h2>
                <?php deliveryFields($location,true); ?>
                <label class="checkout-note">Ghi chú đơn hàng <span>(tùy chọn)</span>
                    <textarea name="order_comments" rows="2" maxlength="1000" placeholder="Ví dụ: Gọi cho mình trước khi giao"><?= e($field('order_comments')) ?></textarea>
                </label>
            </section>
        </div>
        <aside class="basket-summary">
            <div class="checkout-heading"><h2>Đơn hàng của bạn</h2><a href="/cart">Sửa giỏ hàng</a></div>
            <?php require __DIR__.'/checkout-items.php'; ?>
            <fieldset class="payment-picker">
                <legend>Phương thức thanh toán</legend>
                <label class="checkout-method">
                    <input type="radio" name="payment_method" value="cod" <?= $method!=='qr_demo'?'checked':'' ?>>
                    <span>Thanh toán khi nhận hàng</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="12" cy="12" r="3"/></svg>
                </label>
                <label class="checkout-method">
                    <input type="radio" name="payment_method" value="qr_demo" <?= $method==='qr_demo'?'checked':'' ?>>
                    <span>Chuyển khoản QR <em>Mô phỏng</em></span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h3v3h-3zM21 14v3m-7 4h3m4-1v1"/></svg>
                </label>
                <p>QR sẽ hiện sau khi đặt hàng. Đây là bản thực hành, không chuyển tiền thật.</p>
            </fieldset>
            <button class="basket-proceed" type="submit" id="place_order" value="Đặt hàng">Đặt hàng <span aria-hidden="true">→</span></button>
        </aside>
    </form>
</section>
