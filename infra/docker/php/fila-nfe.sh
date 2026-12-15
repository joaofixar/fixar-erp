#!/bin/sh
# O serviço nfe: transmite à Sefaz as notas que o Enviar (legado) ou o Emitir NF-e (tela
# nova) põem em global.Q001. Cada volta do queueNF.php atende uma nota e sai; o laço
# chama de novo. Roda como www-data para o XML e o DANFE ficarem legíveis pelo web.
# error_reporting 24575 = E_ALL sem E_DEPRECATED: o emissor do Hardness enche o log de
# avisos do PHP 8 que escondem o erro de verdade.
set -u

cd /var/www/html/hardness3 || exit 1
mkdir -p "dados_usuarios/${MARIADB_DATABASE:-fixar}/nfe"
chown -R www-data:www-data "dados_usuarios/${MARIADB_DATABASE:-fixar}/nfe" /var/www/html/hardness3/scripts/queueNF/conf.php

parar=0
trap 'parar=1' TERM INT

echo "nfe: fila de transmissão no ar"
while [ "$parar" -eq 0 ]; do
    setpriv --reuid=www-data --regid=www-data --init-groups \
        php -d error_reporting=24575 /var/www/html/hardness3/scripts/queueNF/queueNF.php 2>&1 \
        | grep -v '^\s*$' || true
    sleep 1
done
echo "nfe: parou"
