<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');
session_name('tram_xampp_session');
session_start(['cookie_httponly'=>true, 'cookie_samesite'=>'Lax', 'use_strict_mode'=>true]);
$_SESSION['cart'] ??= [];
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        exit('Phiên đã hết hạn. Hãy tải lại trang rồi thử lại.');
    }
}

function memberInitials(string $name): string {
    $parts = preg_split('/\s+/u',trim($name),-1,PREG_SPLIT_NO_EMPTY);
    return mb_strtoupper(mb_substr($parts[0] ?? '',0,1).(count($parts)>1 ? mb_substr(end($parts),0,1) : ''));
}

function validDeliveryPhone(string $phone): bool {
    return strlen($phone)<=20 && preg_match('/^(?:0|\+84)[0-9]{9,10}$/D', preg_replace('/[ .()-]/', '', $phone)) === 1;
}

function db(): PDO {
    static $connection;
    if (!$connection) {
        $config = require __DIR__.'/../runtime/store.php';
        $connection = new PDO('mysql:host=127.0.0.1;port='.($config['port'] ?? 3306).';dbname='.($config['name'] ?? 'tramluu_php').';charset=utf8mb4',
            ($config['name'] ?? 'tram_store'), $config['password'], [
                PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES=>false,
                PDO::MYSQL_ATTR_INIT_COMMAND=>"SET time_zone = '+07:00'"
            ]);
    }
    return $connection;
}
function adminHash(): string {
    return (require __DIR__.'/../runtime/store.php')['admin'];
}
function queryDb(string $sql, array $args): PDOStatement {
    $statement = db()->prepare($sql);
    $statement->execute($args);
    return $statement;
}
function rows(string $sql, array $args=[]): array {
    return queryDb($sql,$args)->fetchAll();
}
function one(string $sql, array $args=[]): ?array {
    return queryDb($sql,$args)->fetch() ?: null;
}
function run(string $sql, array $args=[]): int {
    return queryDb($sql,$args)->rowCount();
}
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
// All storefront queries alias variants as v and games as g. Round once per disc.
const UNIT_PRICE_SQL = 'GREATEST(1, ROUND(v.price * (100 - g.sale_percent) / 100))';
function saleBadge(int $percent): string {
    return $percent ? '<span class="sale-badge">−'.$percent.'%</span>' : '';
}
function money($price): string {
    return number_format((float)$price,0,',','.').' ₫';
}
function platformName(string $slug): string {
    return ['ps4'=>'PS4','ps5'=>'PS5','switch'=>'Nintendo Switch'][$slug] ?? $slug;
}
function csrf(): string {
    return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">';
}
function flash(string $message): void {
    $_SESSION['message'] = $message;
}
function redirect(string $url): never {
    header('Location: '.$url,true,303);
    exit;
}
