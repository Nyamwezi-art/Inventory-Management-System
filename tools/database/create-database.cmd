@echo off
"C:\xampp\mysql\bin\mysql.exe" --host=127.0.0.1 --port=3308 --user=root -e "CREATE DATABASE IF NOT EXISTS `inventory_system` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if %errorlevel%==0 (echo Database inventory_system is ready.) else (echo Start MySQL first using start-mysql.cmd.)
pause
