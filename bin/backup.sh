#!/usr/bin/env bash
# Nightly backup, run by cron on the mini PC from the project folder:
#   15 3 * * * cd /srv/workout && BACKUP_REMOTE=remote:workout-backups bin/backup.sh >> backups/backup.log 2>&1
# 1. Writes a consistent snapshot inside the container (kept 14 days in the data volume).
# 2. Copies the snapshots out to ./backups on the mini PC.
# 3. Copies them off the machine with rclone to $BACKUP_REMOTE.
set -euo pipefail
cd "$(dirname "$0")/.."

fail() {
    echo "$(date -Is) backup FAILED: $*" >&2
    exit 1
}

[ -n "${BACKUP_REMOTE:-}" ] || fail "BACKUP_REMOTE is not set (an rclone remote and folder, e.g. remote:workout-backups)"
command -v rclone >/dev/null || fail "rclone is not installed"

docker compose exec -T app php artisan backup:run || fail "the snapshot inside the container failed"

mkdir -p backups
container=$(docker compose ps -q app)
[ -n "$container" ] || fail "the app container is not running"
docker cp "$container:/data/backups/." backups/ || fail "copying snapshots out of the container failed"

# Keep the local copy in step with the container's 14 days.
find backups -name 'workout-*.sqlite' -mtime +14 -delete

rclone copy backups "$BACKUP_REMOTE" --include 'workout-*.sqlite' || fail "rclone copy to $BACKUP_REMOTE failed"

echo "$(date -Is) backup OK: $(ls backups/workout-*.sqlite | tail -1)"
