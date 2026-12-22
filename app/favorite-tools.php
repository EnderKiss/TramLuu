<?php
const HEART_PATH = 'M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78Z';

function favoriteIds(): array {
    if (!isset($_SESSION['customer'])) return [];
    $ids = array_column(rows('SELECT f.game_id FROM favorites f JOIN games g ON g.id=f.game_id
        WHERE f.customer_id=? AND g.active=1 ORDER BY f.created_at DESC,f.game_id DESC',
        [$_SESSION['customer']['id']]),'game_id');
    return array_map('intval',$ids);
}

function saveFavorite(int $customerId,int $gameId): void {
    run('INSERT INTO favorites(customer_id,game_id)
        SELECT ?,id FROM games WHERE id=? AND active=1
        ON DUPLICATE KEY UPDATE game_id=VALUES(game_id)',[$customerId,$gameId]);
}

function favoriteButton(array $game,array $ids): void {
    $saved = in_array((int)$game['id'],$ids,true);
    $verb = $saved ? 'Bỏ yêu thích' : 'Thêm vào yêu thích';
    ?>
    <button type="button" class="fav-heart" data-game="<?= (int)$game['id'] ?>" data-name="<?= e($game['name']) ?>"
        aria-pressed="<?= $saved?'true':'false' ?>" aria-label="<?= e($verb.' · '.$game['name']) ?>" title="<?= $verb ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= HEART_PATH ?>"/></svg>
    </button>
    <?php
}
