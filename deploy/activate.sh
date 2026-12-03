#!/usr/bin/env bash
# Runs on the server, from the deploy workflow, once the release is unpacked:
#   bash /var/www/flash-sales-php/releases/<sha>/deploy/activate.sh <sha>
set -euo pipefail
umask 002

app=flash-sales-php
root=/var/www/$app
release=$root/releases/$1
previous=$(readlink "$root/current" || true)
artisan() { sudo -u www-data php8.5 artisan "$@"; }
log=$root/shared/deploy.log
touch "$log" && chmod 640 "$log"
echo "== $(date -Is) release $1" >>"$log"

# Command output can carry credentials (DB errors echo the user), and the workflow log is public:
# keep it on the server and print only which step failed.
run() {
    local step=$1
    shift
    if ! "$@" >>"$log" 2>&1; then
        echo "flash-sales-php: $step failed, details in $log on the server" >&2
        exit 1
    fi
}

cd "$release"
ln -sfn "$root/shared/.env" .env
rm -rf storage
ln -sfn "$root/shared/storage" storage
mkdir -p storage/app/public storage/framework/{cache/data,sessions,views} storage/logs
chmod -R g+w bootstrap/cache

run migrate artisan migrate --force
# The seeder recreates event 1 with the default stock, so only the first deploy runs it.
if [ -z "$previous" ]; then
    run seed artisan db:seed --force
fi
run optimize artisan optimize

ln -sfn "$release" "$root/current.next"
mv -Tf "$root/current.next" "$root/current"
sudo systemctl reload php8.5-fpm

if curl -fsS -o /dev/null --resolve php.bcode.live:443:127.0.0.1 https://php.bcode.live/up; then
    ls -1dt "$root"/releases/*/ | tail -n +6 | xargs -r rm -rf
    echo "$app: release $1 live"
    exit 0
fi

echo "$app: /up did not answer, rolling back (storage/logs/laravel.log on the server)" >&2
if [ -n "$previous" ]; then
    ln -sfn "$previous" "$root/current.next"
    mv -Tf "$root/current.next" "$root/current"
    sudo systemctl reload php8.5-fpm
fi
exit 1
