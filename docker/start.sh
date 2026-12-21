#!/bin/sh

set -eu

mkdir -p \
    /tmp/storage/app/public \
    /tmp/storage/framework/cache/data \
    /tmp/storage/framework/sessions \
    /tmp/storage/framework/views \
    /tmp/storage/logs

chmod -R ug+rwx /tmp/storage

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
