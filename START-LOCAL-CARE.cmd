@echo off
setlocal
cd /d "%~dp0"
if not exist "data\vita-preview\current" (
  echo The existing local Care workspace is missing. No data has been changed.
  pause
  exit /b 1
)
set "CARE_FILE_ROOT=%~dp0data\vita-preview"
set "CARE_THEME_MEDIA_ROOT=%~dp0examples\vita\theme"
set "CARE_CONFIG_FILE=%~dp0data\vita-preview\unconfigured.php"
set "CARE_STATIC_PUBLISH=1"
set "CARE_PUBLIC_DEMO=0"
set "CARE_ALLOW_INDEXING=0"
set "CARE_FRONTEND_ORIGIN=http://127.0.0.1:8060"
set "CARE_ACCOUNT_MAILER_DSN="
set "LOGIN_MAIL_FROM="
set "CARE_SUPPORT_EMAIL="
set "MAILER_DSN=null://null"
echo Open http://127.0.0.1:8060/manage/ in your browser.
echo Sign in with your existing Care CMS account. Keep this window open.
if exist "..\..\work\php-runtime\php.exe" (
  "..\..\work\php-runtime\php.exe" -S 127.0.0.1:8060 -t public public/index.php
) else (
  php -S 127.0.0.1:8060 -t public public/index.php
)
pause
