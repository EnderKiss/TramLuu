@echo off
setlocal EnableExtensions DisableDelayedExpansion
cd /d "%~dp0"
chcp 65001 >nul
title Tram Luu - XAMPP
set "TL_PHP="
if /i "%~1"=="--chon" goto choose
if not "%~1"=="" (
  set "TL_INPUT=%~1"
  goto resolve
)
if exist "runtime\php-path.txt" set /p "TL_PHP="<"runtime\php-path.txt"
if defined TL_PHP if exist "%TL_PHP%" goto check
set "TL_PHP="
rem Prefer the XAMPP instance whose control panel or MySQL is running.
for /f "usebackq delims=" %%P in (`powershell.exe -NoProfile -NonInteractive -Command "[Console]::OutputEncoding=[Text.UTF8Encoding]::new($false); foreach($name in 'xampp-control','mysqld','mariadbd','httpd'){foreach($p in (Get-Process -Name $name -ErrorAction SilentlyContinue)){if(!$p.Path){continue}; $root=Split-Path -LiteralPath $p.Path; if($name -ne 'xampp-control'){$root=Split-Path (Split-Path -LiteralPath $root)}; $exe=Join-Path $root 'php\php.exe'; if(Test-Path -LiteralPath $exe -PathType Leaf){[Console]::WriteLine($exe);exit}}}"`) do if not defined TL_PHP set "TL_PHP=%%P"
if defined TL_PHP if exist "%TL_PHP%" goto check
set "TL_PHP="
if defined XAMPP_HOME if exist "%XAMPP_HOME%\php\php.exe" set "TL_PHP=%XAMPP_HOME%\php\php.exe"
for %%D in (%~d0 C: D: E: F: G: H: I: J: K: L: M: N: O: P: Q: R: S: T: U: V: W: X: Y: Z:) do if not defined TL_PHP if exist "%%D\xampp\php\php.exe" set "TL_PHP=%%D\xampp\php\php.exe"
if not defined TL_PHP for %%P in (php.exe) do set "TL_PHP=%%~$PATH:P"
if defined TL_PHP goto check

:choose
echo.
echo Nhập hoặc kéo thư mục XAMPP vào đây, ví dụ D:\Phan mem\xampp.
echo Bạn cũng có thể kéo tệp php.exe vào đây. Nhấn Enter để thoát.
set "TL_INPUT="
set /p "TL_INPUT=Đường dẫn: "
if not defined TL_INPUT exit /b 1
:resolve
setlocal EnableDelayedExpansion
set "TL_INPUT=!TL_INPUT:"=!"
set "TL_PHP="
if exist "!TL_INPUT!\php\php.exe" set "TL_PHP=!TL_INPUT!\php\php.exe"
if exist "!TL_INPUT!\php.exe" set "TL_PHP=!TL_INPUT!\php.exe"
if /i "!TL_INPUT:~-8!"=="\php.exe" if exist "!TL_INPUT!" set "TL_PHP=!TL_INPUT!"
if not defined TL_PHP (
  endlocal
  echo Không tìm thấy php.exe. Vui lòng chọn lại.
  goto choose
)
for %%P in ("!TL_PHP!") do (
  endlocal
  set "TL_PHP=%%~fP"
)
:check
for %%P in ("%TL_PHP%") do set "TL_EXT=%%~dpPext"
echo PHP: "%TL_PHP%"
"%TL_PHP%" -n -d "extension_dir=%TL_EXT%" -d extension=pdo_mysql -d extension=mbstring -d extension=fileinfo -r "exit(PHP_VERSION_ID >= 80200 && extension_loaded('pdo_mysql') && extension_loaded('mbstring') && extension_loaded('fileinfo') ? 0 : 1);"
if errorlevel 1 (
  echo Cần PHP 8.2 trở lên có pdo_mysql, mbstring và fileinfo.
  goto choose
)
"%TL_PHP%" -n -d "extension_dir=%TL_EXT%" -d extension=pdo_mysql -d extension=mbstring -d extension=fileinfo install.php
if errorlevel 1 (
  pause
  exit /b 1
)
>runtime\php-path.txt <nul set /p "=%TL_PHP%"
echo Mở http://127.0.0.1:18087/ trong trình duyệt. Giữ cửa sổ này khi dùng web.
"%TL_PHP%" -n -d "extension_dir=%TL_EXT%" -d extension=pdo_mysql -d extension=mbstring -d extension=fileinfo -d session.save_path=runtime/sessions -d display_errors=0 -S 127.0.0.1:18087 -t public router.php
if errorlevel 1 pause
