#!/bin/sh
# Salin bundle backup ke penyimpanan terpisah memakai rclone.
# Contoh: rclone config, lalu BACKUP_OFFSITE_REMOTE=gdrive:smata-backups scripts/backup-offsite.sh
set -eu
cd "$(dirname "$0")/.."

if [ -z "${BACKUP_OFFSITE_REMOTE:-}" ]; then
    echo "Isi BACKUP_OFFSITE_REMOTE terlebih dahulu, misalnya gdrive:smata-backups." >&2
    exit 1
fi
if ! command -v rclone >/dev/null 2>&1; then
    echo "rclone belum terpasang di server ini." >&2
    exit 1
fi

php bin/backup-daily verify latest
exec rclone copy storage/backups "$BACKUP_OFFSITE_REMOTE" \
    --include 'backup-*.sql' \
    --include 'files-*.zip' \
    --include 'manifest-*.json' \
    --include 'LATEST'
