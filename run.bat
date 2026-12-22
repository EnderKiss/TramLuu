@echo off
setlocal EnableExtensions DisableDelayedExpansion
chcp 65001 >nul
title Tram Luu
cd /d "%~dp0" || exit /b 1
if not exist "launch.php" (
  echo Hay giai nen toan bo thu muc ma nguon truoc khi chay run.bat.
  pause
  exit /b 1
)
set "TL_HOME=%CD%"
set "TL_OPTION="
if /i "%~1"=="--no-browser" set "TL_OPTION=--no-browser"
if not exist "runtime" mkdir runtime
echo TRAM LUU  /  Windows 64-bit
echo "%TL_HOME%"
powershell.exe -NoProfile -Command "try{$w=New-Object Net.WebClient;$w.Proxy=$null;$w.Encoding=[Text.Encoding]::UTF8; $page=$w.DownloadString('http://127.0.0.1:18087/'); if($page.Contains('favorites-token') -and $page.Contains('class=\"bag\"')){exit 0}}catch{};exit 1"
if not errorlevel 1 (
  if not defined TL_OPTION start "" "http://127.0.0.1:18087/"
  exit /b 0
)
:detect
powershell.exe -NoProfile -Command ^
 "$ErrorActionPreference='Stop'; [Console]::OutputEncoding=[Text.UTF8Encoding]::new($false); $dirs=@(); $php=$null; $mysql=$false; $panel=$null;" ^
 "if(Test-Path runtime/php-path.txt){$dirs+=Split-Path -LiteralPath (Get-Content runtime/php-path.txt -Encoding UTF8 -Raw).Trim()};" ^
 "foreach($n in 'xampp-control','mysqld','mariadbd','httpd'){foreach($p in (Get-Process $n -ErrorAction SilentlyContinue)){if($p.Path){$d=Split-Path -LiteralPath $p.Path; if($n -ne 'xampp-control'){$d=Split-Path (Split-Path -LiteralPath $d)}; $dirs+=$d}}};" ^
 "$dirs+=@($env:XAMPP_HOME,$env:TL_HOME); foreach($drive in [IO.DriveInfo]::GetDrives()){if($drive.DriveType -eq 'Fixed'){$dirs+=($drive.Name+'xampp')}}; $dirs+=$env:PATH.Split(';');" ^
 "function Probe($f){if(!(Test-Path -LiteralPath $f -PathType Leaf)){return $false}; $ext=Join-Path (Split-Path -LiteralPath $f) ext; $m=(& $f -n -d ('extension_dir='+$ext) -d extension=mbstring -d extension=fileinfo -d extension=pdo_mysql -m 2>$null); $ver=(& $f -n -r 'echo PHP_VERSION_ID;' 2>$null); return ([int]$ver -ge 80200 -and $m -contains 'mbstring' -and $m -contains 'fileinfo' -and $m -contains 'pdo_mysql')};" ^
 "foreach($d in $dirs){if(!$d -or $d.StartsWith('\\') -or ![IO.Directory]::Exists($d)){continue}; if(!$panel -and (Test-Path -LiteralPath ($d+'/xampp-control.exe'))){$panel=$d+'/xampp-control.exe'}; foreach($s in '/mysql/bin/mysqld.exe','/mysql/bin/mariadbd.exe','/mysqld.exe','/mariadbd.exe'){if([IO.File]::Exists($d+$s)){$mysql=$true}}; if(!$php){foreach($s in '/php/php.exe','/php.exe'){try{if(Probe ($d+$s)){$php=[IO.Path]::GetFullPath($d+$s);break}}catch{}}}};" ^
 "if($php){Write-Host 'PHP:' $php; [IO.File]::WriteAllText((Join-Path $env:TL_HOME 'runtime/php-path.txt'),$php)}else{Write-Host 'Thieu PHP 8.2+ hoac pdo_mysql, mbstring, fileinfo.'};" ^
 "$private=Test-Path runtime/private-db; $db=$false; if(!$private){$c=New-Object Net.Sockets.TcpClient; try{$a=$c.BeginConnect('127.0.0.1',3306,$null,$null);if($a.AsyncWaitHandle.WaitOne(600)){$c.EndConnect($a);$mysql=$true;$c.ReceiveTimeout=1500;$r=$c.GetStream();for($i=0;$i -lt 4;$i++){[void]$r.ReadByte()};$db=($r.ReadByte() -eq 10)}}catch{}finally{$c.Close()}};" ^
 "if($private){$db=Test-Path mariadb/bin/mariadbd.exe}elseif(!$db){if($mysql -or (Test-Path runtime/store.php) -or (Get-Service -Name 'MySQL*','MariaDB*' -ErrorAction SilentlyContinue)){Write-Host 'MySQL chua san sang. Bat MySQL cong 3306 roi thu lai.';if($panel){Write-Host $panel};exit 4};Write-Host 'Chua tim thay MySQL hoac MariaDB.'}; exit (10+[int](!$php)+2*[int](!$db))"
set "TL_MISSING=%errorlevel%"
if "%TL_MISSING%"=="10" goto run
if "%TL_MISSING%"=="4" goto retry
if not "%TL_MISSING%"=="11" if not "%TL_MISSING%"=="12" if not "%TL_MISSING%"=="13" goto error
echo.
echo [1] Tu cai hoac chon thu muc XAMPP da co
echo [2] Cai tu dong phan con thieu tu goi di kem, khong tai mang
echo [3] Thoat
choice /c 123 /n /m "Chon 1, 2 hoac 3: "
if errorlevel 3 exit /b 0
if errorlevel 2 goto auto
echo Chon thu muc XAMPP hoac PHP. Neu chua co, vao https://www.apachefriends.org/download.html
powershell.exe -NoProfile -STA -Command "Add-Type -AssemblyName System.Windows.Forms; $f=New-Object Windows.Forms.FolderBrowserDialog; $f.Description='Chon thu muc XAMPP hoac PHP'; if($f.ShowDialog() -eq 'OK'){$s=Join-Path $f.SelectedPath 'php.exe';[IO.File]::WriteAllText((Join-Path $env:TL_HOME 'runtime/php-path.txt'),$s)}"
:retry
choice /c 10 /n /m "Nhan 1 de kiem tra lai, 0 de thoat: "
if errorlevel 2 exit /b 0
goto restart
:auto
if "%TL_MISSING%"=="12" goto db
echo Dang cai PHP...
call :unpack php 7A89973104659E44B6A3E330A6D035A9EB60DF582D03B487FBC3CD63531A548D
if errorlevel 1 goto error
if "%TL_MISSING%"=="11" goto restart
:db
echo Dang cai MariaDB rieng cho Tram Luu...
call :unpack mariadb 69067CF02ACE6E955AC385E1561BE9FBE1F52D589CDFC2206077880B789D0698
if errorlevel 1 goto error
>runtime\private-db echo 43317
:restart
goto detect
:run
powershell.exe -NoProfile -Command "$p=(Get-Content runtime/php-path.txt -Raw -Encoding UTF8).Trim();$ext=Join-Path (Split-Path -LiteralPath $p) ext; $argsWeb=@();if($env:TL_OPTION -eq '--no-browser'){$argsWeb+='--no-browser'}; & $p -n -d ('extension_dir='+$ext) -d extension=mbstring -d extension=pdo_mysql -d extension=fileinfo launch.php @argsWeb;exit $LASTEXITCODE"
if errorlevel 1 goto error
exit /b 0
:unpack
set "TL_DIR=%~1"
set "TL_HASH=%~2"
powershell.exe -NoProfile -Command "$ErrorActionPreference='Stop';Add-Type -AssemblyName System.IO.Compression.FileSystem;$zip=Join-Path $env:TL_HOME ('tools/'+$env:TL_DIR+'.zip');if([BitConverter]::ToString([Security.Cryptography.SHA256]::Create().ComputeHash([IO.File]::ReadAllBytes($zip))).Replace('-','') -ne $env:TL_HASH){throw 'Goi cai dat khong hop le'};[IO.Compression.ZipFile]::ExtractToDirectory($zip,(Join-Path $env:TL_HOME $env:TL_DIR))"
exit /b %errorlevel%
:error
echo Khong the mo Tram Luu. Vui long kiem tra thong bao ben tren.
pause
exit /b 1
