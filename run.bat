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
:detect
powershell.exe -NoProfile -Command ^
 "$ErrorActionPreference='Stop'; [Console]::OutputEncoding=[Text.UTF8Encoding]::new($false); $dirs=@(); $php=$null; $mysql=$false; $xampp=$null;" ^
 "if(Test-Path runtime/php-path.txt){$cached=Split-Path -LiteralPath (Get-Content runtime/php-path.txt -Encoding UTF8 -Raw).Trim(); $dirs+=$cached; if((Split-Path $cached -Leaf) -eq 'php'){$dirs+=Split-Path -LiteralPath $cached}};" ^
 "foreach($n in 'xampp-control','mysqld','mariadbd','httpd'){foreach($p in (Get-Process $n -ErrorAction SilentlyContinue)){if($p.Path){$d=Split-Path -LiteralPath $p.Path; if($n -ne 'xampp-control'){$d=Split-Path (Split-Path -LiteralPath $d)}; $dirs+=$d}}};" ^
 "$dirs+=@($env:XAMPP_HOME,$env:TL_HOME);foreach($key in 'HKEY_LOCAL_MACHINE\SOFTWARE\xampp','HKEY_LOCAL_MACHINE\SOFTWARE\WOW6432Node\xampp'){try{$dirs+=[Microsoft.Win32.Registry]::GetValue($key,'Install_Dir',$null)}catch{}}; foreach($drive in [IO.DriveInfo]::GetDrives()){if($drive.DriveType -eq 'Fixed'){$dirs+=($drive.Name+'xampp')}}; $dirs+=$env:PATH.Split(';');" ^
 "function Probe($f){if(!(Test-Path -LiteralPath $f -PathType Leaf)){return $false}; $ext=Join-Path (Split-Path -LiteralPath $f) ext; $m=(& $f -n -d ('extension_dir='+$ext) -d extension=mbstring -d extension=fileinfo -d extension=pdo_mysql -m 2>$null); $ver=(& $f -n -r 'echo PHP_VERSION_ID;' 2>$null); return ([int]$ver -ge 80200 -and $m -contains 'mbstring' -and $m -contains 'fileinfo' -and $m -contains 'pdo_mysql')};" ^
 "foreach($d in $dirs){if(!$d -or $d.StartsWith('\\') -or ![IO.Directory]::Exists($d)){continue}; if(!$xampp -and [IO.File]::Exists($d+'/mysql/bin/my.ini') -and [IO.File]::Exists($d+'/mysql/bin/mysqld.exe') -and [IO.File]::Exists($d+'/php/php.exe')){$xampp=[IO.Path]::GetFullPath($d)}; foreach($s in '/mysql/bin/mysqld.exe','/mysql/bin/mariadbd.exe','/mysqld.exe','/mariadbd.exe'){if([IO.File]::Exists($d+$s)){$mysql=$true}}; if(!$php){foreach($s in '/php/php.exe','/php.exe'){try{if(Probe ($d+$s)){$php=[IO.Path]::GetFullPath($d+$s);break}}catch{}}}};" ^
 "if($php){Write-Host 'PHP:' $php; [IO.File]::WriteAllText((Join-Path $env:TL_HOME 'runtime/php-path.txt'),$php)}else{Write-Host 'Thieu PHP 8.2+ hoac pdo_mysql, mbstring, fileinfo.'};" ^
 "function DbState { $c=New-Object Net.Sockets.TcpClient; try{$a=$c.BeginConnect('127.0.0.1',3306,$null,$null);if(!$a.AsyncWaitHandle.WaitOne(350)){return 0};$c.EndConnect($a);$c.ReceiveTimeout=1500;$r=$c.GetStream();for($i=0;$i -lt 4;$i++){if($r.ReadByte() -lt 0){return 2}};if($r.ReadByte() -eq 10){return 1};return 2}catch{if($c.Connected){return 2};return 0}finally{$c.Close()}};" ^
 "if(Test-Path runtime/private-db){$db=Test-Path mariadb/bin/mariadbd.exe;exit (10+[int](!$php)+2*[int](!$db))};" ^
 "$state=DbState; if($state -eq 0 -and $xampp){" ^
 "  $ini=Join-Path $xampp 'mysql/bin/my.ini'; $exe=Join-Path $xampp 'mysql/bin/mysqld.exe';" ^
 "  $section=''; foreach($line in [IO.File]::ReadLines($ini)){if($line -match '^\s*\[([^\]]+)\]'){$section=$Matches[1]};if($section -eq 'mysqld' -and $line -match '^\s*port\s*=\s*(\d+)' -and $Matches[1] -ne '3306'){Write-Host 'MySQL cua XAMPP khong dung cong 3306. Kiem tra my.ini.';exit 4}};" ^
 "  Write-Host 'Dang khoi dong MySQL tai' $xampp; $proc=$null;" ^
 "  try{$proc=Start-Process -FilePath $exe -WorkingDirectory $xampp -ArgumentList '--defaults-file=mysql/bin/my.ini','--standalone','--bind-address=127.0.0.1' -WindowStyle Hidden -PassThru}catch{Write-Host $_.Exception.Message;exit 4};" ^
 "  for($i=0;$i -lt 60;$i++){Start-Sleep -Milliseconds 250;$state=DbState;if($state -eq 1 -or $proc.HasExited){break}};" ^
 "  if($state -ne 1){Write-Host 'MySQL chua san sang. Kiem tra log trong mysql/data hoac XAMPP Control Panel.';exit 4}" ^
 "}; if($state -eq 2){Write-Host 'Cong 3306 dang ban hoac MySQL chua san sang.';exit 4};" ^
 "if($state -eq 1){Write-Host 'MySQL san sang.';exit (10+[int](!$php))}; if($mysql -or (Test-Path runtime/store.php) -or (Get-Service -Name 'MySQL*','MariaDB*' -ErrorAction SilentlyContinue)){Write-Host 'Khong tim thay XAMPP. Chon thu muc XAMPP hoac bat MySQL tren cong 3306.';exit 4};Write-Host 'Chua tim thay MySQL hoac MariaDB.';exit (12+[int](!$php))"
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
:choose
echo Chon thu muc XAMPP hoac PHP. Neu chua co, vao https://www.apachefriends.org/download.html
powershell.exe -NoProfile -STA -Command "Add-Type -AssemblyName System.Windows.Forms; $f=New-Object Windows.Forms.FolderBrowserDialog; $f.Description='Chon thu muc XAMPP hoac PHP'; if($f.ShowDialog() -eq 'OK'){$s=Join-Path $f.SelectedPath 'php.exe';[IO.File]::WriteAllText((Join-Path $env:TL_HOME 'runtime/php-path.txt'),$s)}"
:retry
choice /c 120 /n /m "1. Kiem tra lai    2. Chon XAMPP    0. Thoat: "
if errorlevel 3 exit /b 0
if errorlevel 2 goto choose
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
powershell.exe -NoProfile -Command "try{$w=New-Object Net.WebClient;$w.Proxy=$null;$w.Encoding=[Text.Encoding]::UTF8; $page=$w.DownloadString('http://127.0.0.1:18087/'); if($page.Contains('favorites-token') -and $page.Contains('class=\"bag\"')){exit 0}}catch{};exit 1"
if not errorlevel 1 (
  if not defined TL_OPTION start "" "http://127.0.0.1:18087/"
  exit /b 0
)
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
