@echo off
rem Starts the PHP Training site at http://localhost:8080 (needs PHP 8.4 on the PATH).
cd /d "%~dp0"
start "" http://localhost:8080
php -S localhost:8080
