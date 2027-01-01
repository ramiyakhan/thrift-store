@echo off
setlocal
cd /d "%~dp0"
set "THRIFT_PHP=%~dp0..\..\php\php.exe"
if not exist "%THRIFT_PHP%" set "THRIFT_PHP=C:\xampp\php\php.exe"
if not exist "%THRIFT_PHP%" (
  echo Copy the marketplace folder to your XAMPP htdocs folder first.
  pause
  exit /b 1
)
echo thrift.  /  Local account settings
echo.
"%THRIFT_PHP%" "app\reset_admin.php" --show
if errorlevel 1 goto end
echo.
echo Choose 10 to 72 characters. Press Ctrl+C to leave.
powershell.exe -NoLogo -NoProfile -Command "$ErrorActionPreference='Stop'; $OutputEncoding=New-Object System.Text.UTF8Encoding($false); $a=Read-Host 'New password' -AsSecureString; $b=Read-Host 'Repeat password' -AsSecureString; @(([System.Net.NetworkCredential]::new('', $a)).Password, ([System.Net.NetworkCredential]::new('', $b)).Password) | & $env:THRIFT_PHP 'app\reset_admin.php'; exit $LASTEXITCODE"
:end
echo.
pause
endlocal
