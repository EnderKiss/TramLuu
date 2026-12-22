<?php
if (PHP_SAPI !== 'cli') exit;
chdir(__DIR__);
date_default_timezone_set('Asia/Ho_Chi_Minh');
$base = str_replace('\\','/',__DIR__);
$url = 'http://127.0.0.1:18087/';
function startDemoProcess(array $args) {
    $process = proc_open($args,[0=>['file','NUL','r'],1=>['file','runtime/demo.log','a'],2=>['file','runtime/demo.log','a']],$pipes,__DIR__,null,['bypass_shell'=>true]);
    if (!$process) throw new RuntimeException('Không chạy được '.$args[0]);
    return $process;
}
function waitForDemo($process, callable $ready) {
    for ($n=0;$n<100;$n++) {
        usleep(250000);
        if (!proc_get_status($process)['running']) break;
        if ($ready()) return;
    }
    throw new RuntimeException('Dịch vụ không khởi động được. Kiểm tra runtime/demo.log.');
}
$exit = 0;
$ownerLock = null;
try {
    echo "TRẠM LƯU  |  DEMO NỘI BỘ\n";
    $private = is_file('runtime/private-db');
    foreach ($private ? [18087,43317] : [18087] as $port) {
        if (@fsockopen('127.0.0.1',$port,$errno,$error,1)) throw new RuntimeException("Cổng $port đang bận. Kiểm tra cửa sổ Trạm Lưu đang chạy.");
    }
    if (!is_dir('runtime') && !mkdir('runtime')) throw new RuntimeException('Hãy giải nén vào thư mục có quyền ghi.');
    if (!is_dir('runtime/sessions')) mkdir('runtime/sessions');
    if (!$private) {
        if (in_array('--start-xampp',$argv,true)) {
            require_once __DIR__.'/xampp.php';
            $ownerLock = startXamppForWeb();
        }
        require __DIR__.'/install.php';
    } else {
        $config = 'runtime/store.php';
        if (!file_exists($config)) {
            if (is_dir('runtime/data')) throw new RuntimeException('Đã có dữ liệu nhưng thiếu cấu hình. Hãy giải nén vào thư mục mới.');
            $settings = ['port'=>43317, 'root'=>bin2hex(random_bytes(20)), 'password'=>bin2hex(random_bytes(24)),
                'admin'=>password_hash('123456',PASSWORD_DEFAULT)];
            if (!file_put_contents($config,"<?php\nreturn ".var_export($settings,true).";\n")) throw new RuntimeException('Không ghi được cấu hình.');
        }
        $settings = require $config;
        if (!is_dir('runtime/data')) {
            echo "Đang tạo cơ sở dữ liệu riêng cho lần chạy đầu…\n";
            $init = startDemoProcess(["$base/mariadb/bin/mariadb-install-db.exe","--datadir=$base/runtime/data","--password=".$settings['root'],'--port=43317']);
            if (proc_close($init)!==0) throw new RuntimeException('Không tạo được dữ liệu. Xem runtime/demo.log.');
        }
        $server = startDemoProcess(["$base/mariadb/bin/mariadbd.exe",'--no-defaults',"--basedir=$base/mariadb",
            "--datadir=$base/runtime/data",'--bind-address=127.0.0.1','--port=43317','--console','--local-infile=0']);
        waitForDemo($server,function() use (&$db,$settings) {
            try {
                $db = new PDO('mysql:host=127.0.0.1;port=43317;charset=utf8mb4','root',$settings['root'],
                    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_TIMEOUT=>2]);
                return true;
            } catch (PDOException $e) {return false;}
        });
        $db->exec("SET time_zone='+07:00'");
        if (!$db->query("SHOW DATABASES LIKE 'tramluu_php'")->fetchColumn()) {
            $db->exec("CREATE DATABASE tramluu_php CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $db->exec('USE tramluu_php');
            require __DIR__.'/database/demo.php';
            $db->exec("CREATE USER 'tram_store'@'127.0.0.1' IDENTIFIED BY '".$settings['password']."'");
            $db->exec("GRANT SELECT,INSERT,UPDATE,DELETE ON tramluu_php.* TO 'tram_store'@'127.0.0.1'");
        }
    }
    $web = startDemoProcess([PHP_BINARY,'-n','-d','extension_dir='.dirname(PHP_BINARY).'/ext','-d','extension=pdo_mysql',
        '-d','extension=mbstring','-d','extension=fileinfo','-d',"session.save_path=$base/runtime/sessions",
        '-d','display_errors=0','-d','log_errors=1','-S','127.0.0.1:18087','-t',"$base/public","$base/router.php"]);
    waitForDemo($web,fn()=>str_contains((string)@file_get_contents($url),'Trạm Lưu'));
    echo "\nĐã sẵn sàng  $url\nGiữ cửa sổ này khi dùng web. Nhấn ENTER tại đây để tắt.\n";
    if (!in_array('--no-browser',$argv,true)) exec('explorer.exe http://127.0.0.1:18087/');
    fgets(STDIN);
} catch (Throwable $e) {
    fwrite(STDERR,"Lỗi: ".$e->getMessage()."\n");
    $exit = 1;
} finally {
    if (isset($web)) {proc_terminate($web); proc_close($web);}
    if ($ownerLock) releaseXamppForWeb($ownerLock);
    if ($private && isset($db)) {
        if ($db->inTransaction()) $db->rollBack();
        try { $db->exec('SHUTDOWN'); } catch (PDOException $ignored) {
            $shutdown = new PDO('mysql:host=127.0.0.1;port=43317','root',$settings['root']);
            $shutdown->exec('SHUTDOWN');
        }
        $db = null;
        proc_close($server);
    }
}
exit($exit);
