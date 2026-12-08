@echo off
setlocal
set "WIJHA_PHP=C:\xampp\php\php.exe"
if not exist "%WIJHA_PHP%" (
  echo PHP was not found. Update WIJHA_PHP in this file.
  exit /b 1
)
"%WIJHA_PHP%" "%~dp0..\artisan" travel:work
exit /b %errorlevel%
