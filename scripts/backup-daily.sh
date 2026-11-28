#!/bin/sh
# Penjadwal cron hosting: jalankan berkas ini tiap hari, mis. 02:00.
set -eu
cd "$(dirname "$0")/.."
mkdir -p storage/logs
exec php bin/backup-daily create >> storage/logs/backup.log 2>&1
