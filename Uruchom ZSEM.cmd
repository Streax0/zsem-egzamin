@echo off
setlocal
set "ROOT=%~dp0"
if not exist "%ROOT%landing.php" (
  echo Nie znaleziono landing.php obok uruchamiacza.
  pause
  exit /b 1
)

set "XAMPP="
if defined XAMPP_HOME call :tryXampp "%XAMPP_HOME%"
if not defined XAMPP call :tryXampp "C:\xampp"
if not defined XAMPP call :tryXampp "D:\xampp"
if not defined XAMPP call :tryXampp "%ROOT%..\.."
if not defined XAMPP (
  echo Nie znaleziono XAMPP. Ustaw XAMPP_HOME na folder instalacji XAMPP.
  pause
  exit /b 1
)

if exist "%XAMPP%\xampp-control.exe" start "" "%XAMPP%\xampp-control.exe"
tasklist /FI "IMAGENAME eq mysqld.exe" /NH | find /I "mysqld.exe" >nul
if errorlevel 1 (
  if exist "%XAMPP%\mysql_start.bat" start "ZSEM MariaDB" /D "%XAMPP%" "%XAMPP%\mysql_start.bat"
)

for /f %%P in ('powershell -NoProfile -Command "Get-Random -Minimum 18000 -Maximum 49000"') do set "PORT=%%P"
if not defined PORT set "PORT=18765"
echo ZSEM Tech: http://127.0.0.1:%PORT%/landing.php
echo Aby zatrzymac strone, zamknij okno ZSEM PHP.
start "ZSEM PHP" /D "%ROOT%" "%XAMPP%\php\php.exe" -S 127.0.0.1:%PORT% -t "%ROOT%."
timeout /t 2 /nobreak >nul
start "" "http://127.0.0.1:%PORT%/landing.php"
exit /b 0

:tryXampp
if exist "%~1\php\php.exe" for %%D in ("%~1") do set "XAMPP=%%~fD"
exit /b 0
