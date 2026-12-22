<?php
if (PHP_SAPI !== 'cli') exit;
chdir(__DIR__);
date_default_timezone_set('Asia/Ho_Chi_Minh');
try {
    if (PHP_VERSION_ID < 80200) throw new RuntimeException('Cần XAMPP có PHP 8.2 trở lên.');
    foreach (['pdo_mysql','mbstring','fileinfo'] as $ext) {
        if (!extension_loaded($ext)) throw new RuntimeException("Thiếu tiện ích PHP $ext.");
    }
    if (@fsockopen('127.0.0.1',18087,$errno,$error,1)) throw new RuntimeException('Cổng 18087 đang bận. Kiểm tra cửa sổ web đã mở.');
    if (!is_dir('runtime/sessions') && !mkdir('runtime/sessions',0777,true)) throw new RuntimeException('Hãy giải nén vào thư mục có quyền ghi.');
    $file = 'runtime/store.php';
    if (!is_file($file)) {
        echo "Đang tạo dữ liệu mẫu cho lần mở đầu tiên…\n";
        $db = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $name = 'tramluu_demo_'.bin2hex(random_bytes(5));
        $key = bin2hex(random_bytes(24));
        $db->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $db->exec("USE `$name`");
        $db->exec("SET time_zone='+07:00'");
        require __DIR__.'/database/demo.php';
        $db->exec("CREATE USER '$name'@'127.0.0.1' IDENTIFIED BY '$key'");
        $db->exec("GRANT SELECT,INSERT,UPDATE,DELETE ON `$name`.* TO '$name'@'127.0.0.1'");
        $config = ['name'=>$name,'password'=>$key,'admin'=>password_hash('123456',PASSWORD_DEFAULT)];
        if (!file_put_contents($file,"<?php\nreturn ".var_export($config,true).";\n")) throw new RuntimeException('Không lưu được cấu hình.');
    }
    $config = require $file;
    $name = $config['name'];
    $check = new PDO("mysql:host=127.0.0.1;port=3306;dbname=$name;charset=utf8mb4",$name,$config['password']);
    $check->query('SELECT id FROM games LIMIT 1');
} catch (Throwable $e) {
    if (isset($ownerLock) && $ownerLock) throw $e;
    fwrite(STDERR,"Không mở được web. Kiểm tra MySQL trong XAMPP (cổng 3306).\n".$e->getMessage()."\n");
    exit(1);
}
