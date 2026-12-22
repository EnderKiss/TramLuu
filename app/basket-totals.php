<dl>
    <div><dt>Tạm tính</dt><dd data-subtotal><?= money($total-$shipping+$discount) ?></dd></div>
    <?php if ($code || $discount): ?><div class="basket-saving"><dt>Giảm giá<?= ($checkout || $order) && $code ? " · ".e($code) : "" ?></dt><dd data-discount>−<?= money($discount) ?></dd></div><?php endif ?>
    <div><dt>Giao hàng tiêu chuẩn</dt><dd data-shipping-fee><?= money($shipping) ?></dd></div>
    <div class="basket-total"><dt>Tổng cộng</dt><dd aria-live="polite" data-total><?= money($total) ?></dd></div>
</dl>
