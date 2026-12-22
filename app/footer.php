</main>
<footer class="store-footer">
    <div class="wrap foot">
        <div class="foot-brand">
            <a class="brand" href="/"><i class="save-icon" aria-hidden="true"></i>Trạm Lưu</a>
            <p>Đĩa game console mới và đã qua sử dụng.</p>
            <svg class="save-point" viewBox="0 0 156 32" fill="currentColor" shape-rendering="crispEdges" aria-hidden="true">
                <path fill="#415c4c" d="M0 32v-2h8v-2h8v-4h6v-4h4v-4h8v4h4v4h6v4h8v-4h6v-4h6v-4h6v-4h8v4h4v4h6v4h6v4h14v-4h8v-4h6v-4h4v-4h6v4h4v4h4v4h4v4h6v2h6v2z"/>
                <path fill="#779578" d="M14 32v-2h22v-2h10v-2h16v4h10v-4h8v-4h8v-4h16v4h6v4h8v4h22v2z"/>
                <path d="M92 18V2h2v16zM94 2h12v2h-2v2h-2v2h2v2H94zM48 8h2v2h2v2h-2v2h-2v-2h-2v-2h2zM12 14h2v2h-2zM120 4h2v2h-2zM148 16h2v2h-2z"/>
            </svg>
        </div>
        <nav class="foot-shop" aria-label="Khám phá kho game">
            <h2>Khám phá</h2>
            <a href="/shop">Tất cả game</a>
            <a href="/shop?orderby=date">Game mới về</a>
            <a href="/shop?orderby=price">Giá thấp đến cao</a>
        </nav>
        <nav class="foot-systems" aria-label="Game theo hệ máy">
            <h2>Hệ máy</h2>
            <?php foreach ($platformLinks as $platform=>$platformLabel): ?>
            <a href="/product-category/<?= e($platform) ?>"><?= e($platformLabel) ?></a>
            <?php endforeach ?>
        </nav>
        <nav class="foot-account" aria-label="Tài khoản và mua hàng">
            <h2><?= empty($_SESSION['tl_admin']) ? 'Tài khoản' : 'Quản trị' ?></h2>
            <?php if (!empty($_SESSION['tl_admin'])): ?>
            <a href="/admin">Trang quản trị</a>
            <a href="/admin/orders">Quản lý đơn hàng</a>
            <?php elseif (isset($_SESSION['customer'])): ?>
            <a href="/my-account">Hồ sơ của tôi</a>
            <a href="/my-account#orders">Đơn hàng của tôi</a>
            <?php else: ?>
            <a href="/login">Đăng nhập</a>
            <a href="/register">Tạo tài khoản</a>
            <?php endif ?>
            <a href="/favorites">Game yêu thích</a>
            <a href="/cart">Giỏ hàng</a>
        </nav>
        <a class="foot-top" href="#top" aria-label="Về đầu trang" title="Về đầu trang">
            <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20V4m-7 7 7-7 7 7"/></svg>
        </a>
    </div>
    <div class="wrap credits">
        <span>© <?= date('Y') ?> Trạm Lưu &nbsp;·&nbsp; Đồ án IT6057</span>
        <span>Dữ liệu địa chỉ từ <a href="https://diachiviet.com/du-lieu-mo/" target="_blank" rel="noopener noreferrer">Địa Chỉ Việt</a> · <a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener noreferrer">CC BY 4.0</a></span>
    </div>
</footer>
</body></html>
