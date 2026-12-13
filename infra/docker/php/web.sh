#!/bin/sh
# Sobe o PHP-FPM e o nginx no mesmo contêiner. Se um dos dois cair, o contêiner
# sai e o Docker reinicia (restart: unless-stopped), em vez de ficar meio no ar.
set -e

nginx -t -q

php-fpm --nodaemonize &
fpm=$!
nginx -g 'daemon off;' &
web=$!

parar() {
    kill -TERM "$web" "$fpm" 2>/dev/null || true
    wait "$web" "$fpm" 2>/dev/null || true
    exit 0
}
trap parar TERM INT QUIT

# Espera o primeiro dos dois sair.
while kill -0 "$fpm" 2>/dev/null && kill -0 "$web" 2>/dev/null; do
    sleep 2
done
echo "web: o $(kill -0 "$fpm" 2>/dev/null && echo nginx || echo php-fpm) saiu; o contêiner para" >&2
kill -TERM "$web" "$fpm" 2>/dev/null || true
wait 2>/dev/null || true
exit 1
