<section id="reviews" aria-labelledby="reviews-title">
    <div>
        <h2 id="reviews-title">Đánh giá của người chơi</h2>
        <?php if (($_SESSION['reviewNotice']['game'] ?? null) === $id): ?>
            <p class="notice" role="status"><?= e($_SESSION['reviewNotice']['message']) ?></p>
            <?php unset($_SESSION['reviewNotice']); ?>
        <?php endif ?>
        <?php if ($reviews): ?>
            <p class="review-average">
                <strong><?= number_format(array_sum(array_column($reviews, 'rating')) / count($reviews), 1, ',', '') ?></strong>
                / 5 · <?= count($reviews) ?> đánh giá
            </p>
        <?php else: ?>
            <p>Chưa có đánh giá nào.</p>
        <?php endif ?>
        <?php foreach ($reviews as $review): ?>
            <article>
                <div class="review-by">
                    <strong><?= e($review['author']) ?></strong>
                    <time datetime="<?= date('Y-m-d', strtotime($review['created_at'])) ?>"><?= date('d/m/Y', strtotime($review['created_at'])) ?></time>
                    <?php if ($review['updated_at']): ?><small>Đã chỉnh sửa</small><?php endif ?>
                </div>
                <span role="img" aria-label="<?= (int)$review['rating'] ?> trên 5 sao"><?= str_repeat('★', (int)$review['rating']) . str_repeat('☆', 5 - (int)$review['rating']) ?></span>
                <p><?= nl2br(e($review['body'])) ?></p>
            </article>
        <?php endforeach ?>
    </div>
    <?php if (!isset($_SESSION['customer'])): ?>
    <div class="review-login">
        <h3>Viết đánh giá</h3>
        <p>Bạn có thể đánh giá <?= e($game['name']) ?> khi đơn hàng đã hoàn thành. Hãy đăng nhập bằng tài khoản đã mua game.</p>
        <a class="button alt" href="/login?next=review&amp;game=<?= (int)$game['id'] ?>">Đăng nhập để đánh giá</a>
    </div>
    <?php elseif (!$canReview): ?>
    <div class="review-login">
        <h3>Viết đánh giá</h3>
        <p>Bạn có thể đánh giá <?= e($game['name']) ?> khi đơn hàng có game này chuyển sang trạng thái <strong>Hoàn thành</strong>.</p>
        <a class="button alt" href="/my-account#orders">Xem đơn hàng của tôi</a>
    </div>
    <?php else: ?>
    <form method="post" aria-labelledby="review-write">
        <?= csrf() ?>
        <input type="hidden" name="action" value="review">
        <input type="hidden" name="revision" value="<?= (int)($myReview['revision'] ?? 0) ?>">
        <h3 id="review-write"><?= $myReview ? 'Chỉnh sửa đánh giá' : 'Viết đánh giá' ?></h3>
        <?php if ($myReview): ?>
            <small><?= $myReview['approved'] ? 'Đã đăng' : 'Chờ duyệt' ?> · Mỗi tài khoản có một đánh giá cho game này.</small>
        <?php endif ?>
        <fieldset>
            <legend>Điểm của bạn</legend>
            <div class="review-stars">
                <?php foreach (range(1, 5) as $star): ?>
                    <label title="<?= $star ?> sao">
                        <input type="radio" name="rating" value="<?= $star ?>" aria-label="<?= $star ?> sao" <?= (int)($myReview['rating'] ?? 0)===$star ? 'checked' : '' ?> required>
                        <span aria-hidden="true">★</span>
                    </label>
                <?php endforeach ?>
            </div>
        </fieldset>
        <label>Nhận xét
            <textarea name="body" rows="4" maxlength="3000" required placeholder="Chia sẻ trải nghiệm chơi của bạn…"><?= e($myReview['body'] ?? '') ?></textarea>
        </label>
        <small>Hiển thị với tên <strong><?= e($_SESSION['customer']['name']) ?></strong></small>
        <small><?= $myReview ? 'Khi bạn lưu thay đổi, đánh giá sẽ tạm ẩn cho đến khi được duyệt lại.' : 'Đánh giá sẽ hiển thị sau khi được duyệt.' ?></small>
        <button class="button alt" type="submit"><?= $myReview ? 'Lưu thay đổi' : 'Gửi đánh giá' ?></button>
    </form>
    <?php endif ?>
</section>
