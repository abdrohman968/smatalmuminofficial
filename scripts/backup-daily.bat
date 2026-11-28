@echo off
rem Penjadwal Windows Task Scheduler: jalankan berkas ini tiap hari, mis. 02:00.
cd /d "%~dp0.."
if not exist storage\logs mkdir storage\logs
php bin\backup-daily create >> storage\logs\backup.log 2>&1
exit /b %ERRORLEVEL%
