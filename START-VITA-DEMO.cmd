@echo off
cd /d "%~dp0"
if exist "..\..\work\php-runtime\php.exe" (
  "..\..\work\php-runtime\php.exe" bin\serve-demo.php
) else (
  php bin\serve-demo.php
)
pause
