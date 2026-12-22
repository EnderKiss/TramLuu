<?php
if (PHP_SAPI !== 'cli') exit;

// A separate console keeps the supervisor alive if Windows closes the web console.
// The lock belongs to this invocation only. Windows releases it on process exit.
function startXamppForWeb(): array {
    $key = bin2hex(random_bytes(12));
    $path = __DIR__."/runtime/mysql-$key";
    $lock = fopen("$path.lock",'xb');
    if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('Không tạo được khóa MySQL.');
    echo "Đang khởi động MySQL của XAMPP…\n";
    $command = <<<'PS'
$ErrorActionPreference='Stop'
$argsPhp = '-n -d "extension_dir=' + (Split-Path -LiteralPath $env:TL_PHP_EXE) + '\ext" -d extension=pdo_mysql xampp.php ' + $env:TL_RUN_KEY
Start-Process -FilePath $env:TL_PHP_EXE -ArgumentList $argsPhp -WorkingDirectory $env:TL_HOME -WindowStyle Hidden
PS;
    $launcher = proc_open(['powershell.exe','-NoProfile','-NonInteractive','-Command',$command],
        [0=>['file','NUL','r'],1=>['file','runtime/demo.log','a'],2=>['file','runtime/demo.log','a']],
        $pipes,__DIR__,['TL_PHP_EXE'=>PHP_BINARY,'TL_HOME'=>__DIR__,'TL_RUN_KEY'=>$key]+getenv());
    if (!$launcher || proc_close($launcher)!==0) throw new RuntimeException('Không khởi động được bộ quản lý MySQL.');
    for ($i=0;$i<250;$i++) {
        clearstatcache();
        if (is_file("$path.ready")) return [$lock,$path];
        if (is_file("$path.done")) {
            unlink("$path.done");
            break;
        }
        usleep(100000);
    }
    fclose($lock);
    throw new RuntimeException('MySQL chưa sẵn sàng. Xem runtime/demo.log.');
}

function releaseXamppForWeb(array $owner): void {
    [$lock,$path] = $owner;
    fwrite($lock,'wait');
    fclose($lock);
    for ($i=0;$i<150;$i++) {
        clearstatcache();
        if (is_file("$path.done")) {
            echo file_get_contents("$path.done");
            unlink("$path.done");
            return;
        }
        usleep(100000);
    }
    echo "Chưa xác nhận được trạng thái MySQL. Kiểm tra runtime/demo.log.\n";
}

if (realpath($_SERVER['SCRIPT_FILENAME'])!==__FILE__) return;
$key = $argv[1] ?? '';
if (!preg_match('/^[a-f0-9]{24}$/D',$key)) exit(1);
chdir(__DIR__);
$path = __DIR__."/runtime/mysql-$key";
$lock = fopen("$path.lock",'r');
if (!$lock || flock($lock,LOCK_EX|LOCK_NB)) exit(1);
$result = "Không xác minh được MySQL do web khởi động. Không tắt tiến trình khác.\n";
try {
    $root = trim(file_get_contents('runtime/xampp-path.txt'));
    $pidFile = str_replace('\\','/',"$path.pid");
    $server = proc_open(["$root/mysql/bin/mysqld.exe",'--defaults-file=mysql/bin/my.ini',
        '--standalone','--bind-address=127.0.0.1',"--pid-file=$pidFile"],
        [0=>['file','NUL','r'],1=>['file','runtime/demo.log','a'],2=>['file','runtime/demo.log','a']],
        $pipes,$root);
    if (!$server) throw new RuntimeException('Không chạy được mysqld.exe.');
    $pid = proc_get_status($server)['pid'];
    $connect = static function () use ($server,$pid,$pidFile): PDO {
        $db = new PDO('mysql:host=127.0.0.1;port=3306','root','',[PDO::ATTR_TIMEOUT=>2]);
        $actual = str_replace('\\','/',$db->query('SELECT @@pid_file')->fetchColumn());
        if (!proc_get_status($server)['running'] || strcasecmp($actual,$pidFile)!==0 ||
            (int)@file_get_contents($pidFile)!==$pid) throw new RuntimeException('MySQL đã đổi tiến trình.');
        return $db;
    };
    for ($i=0;$i<80;$i++) {
        usleep(200000);
        if (!proc_get_status($server)['running']) throw new RuntimeException('MySQL đã dừng khi khởi động.');
        try {
            $connect();
            touch("$path.ready");
            break;
        } catch (PDOException $e) {
            if ($i===79 || ($e->errorInfo[1] ?? null)===1045) throw $e;
        }
    }
    flock($lock,LOCK_EX);
    if (proc_get_status($server)['running']) {
        // Verify ownership on the very connection used to request a clean shutdown.
        $connect()->exec('SHUTDOWN');
        proc_close($server);
        $result = "Đã tắt MySQL do Trạm Lưu khởi động.\n";
    } else {
        $result = "Tiến trình MySQL ban đầu đã dừng.\n";
    }
} catch (Throwable $error) {
    file_put_contents('runtime/demo.log',$error->getMessage().PHP_EOL,FILE_APPEND);
} finally {
    $report = !is_file("$path.ready") || fread($lock,4)==='wait';
    fclose($lock);
    @unlink("$path.ready");
    @unlink("$path.lock");
    if ($report) file_put_contents("$path.done",$result);
    else file_put_contents('runtime/demo.log',$result,FILE_APPEND);
}
