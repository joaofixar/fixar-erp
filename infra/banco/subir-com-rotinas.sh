#!/bin/bash
# Sobe o MariaDB oficial. Volume vazio recebe as rotinas pelo
# docker-entrypoint-initdb.d. Volume que já tem dados não passa por essa
# pasta, então o mesmo passo roda aqui, depois que o servidor responde.
set -euo pipefail

marcar="/tmp/rotinas-aplicadas"
pid=0

encerrar() {
    if [ "$pid" -ne 0 ] && kill -0 "$pid" 2>/dev/null; then
        kill -TERM "$pid" 2>/dev/null || true
        wait "$pid" 2>/dev/null || true
    fi
    exit 0
}
trap encerrar TERM INT

ja_tinha_dados=0
if [ -d /var/lib/mysql/mysql ]; then
    ja_tinha_dados=1
fi

/usr/local/bin/docker-entrypoint.sh "$@" &
pid=$!

servidor_final() {
    local cmd
    cmd=$(tr '\0' ' ' < "/proc/${pid}/cmdline" 2>/dev/null || true)
    case "$cmd" in
        *mariadbd*|*mysqld*) return 0 ;;
    esac
    return 1
}

pronto=0
while kill -0 "$pid" 2>/dev/null; do
    if servidor_final && mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" -e "SELECT 1" >/dev/null 2>&1; then
        pronto=1
        break
    fi
    sleep 2
done

if [ "$pronto" -eq 1 ]; then
    echo "Aplicando colunas e índices ausentes"
    bash /usr/local/bin/aplicar-estrutura-ausente.sh || true
    if [ -f /docker-entrypoint-initdb.d/condicoes-de-pagamento.sql ]; then
        echo "Aplicando condições de pagamento"
        mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" "${MARIADB_DATABASE:-fixar}" \
            < /docker-entrypoint-initdb.d/condicoes-de-pagamento.sql || true
    fi
    if [ -f /docker-entrypoint-initdb.d/arranjo-da-grade.sql ]; then
        echo "Aplicando arranjo da grade"
        mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" "${MARIADB_DATABASE:-fixar}" \
            < /docker-entrypoint-initdb.d/arranjo-da-grade.sql || true
    fi
    if [ -f /docker-entrypoint-initdb.d/fotos-do-produto.sql ]; then
        echo "Aplicando fotos do produto"
        mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" "${MARIADB_DATABASE:-fixar}" \
            < /docker-entrypoint-initdb.d/fotos-do-produto.sql || true
    fi
    if [ -f /docker-entrypoint-initdb.d/notificacoes.sql ]; then
        echo "Aplicando notificações"
        mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" "${MARIADB_DATABASE:-fixar}" \
            < /docker-entrypoint-initdb.d/notificacoes.sql || true
    fi
    if [ -f /docker-entrypoint-initdb.d/acessos.sql ]; then
        echo "Aplicando as tabelas do acesso"
        mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" "${MARIADB_DATABASE:-fixar}" \
            < /docker-entrypoint-initdb.d/acessos.sql || true
    fi
    if [ -f /docker-entrypoint-initdb.d/email.sql ]; then
        echo "Aplicando o histórico de e-mails"
        mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" "${MARIADB_DATABASE:-fixar}" \
            < /docker-entrypoint-initdb.d/email.sql || true
    fi
    if [ -f /docker-entrypoint-initdb.d/quotation.sql ]; then
        echo "Aplicando os itens juntados da Quotation"
        mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" "${MARIADB_DATABASE:-fixar}" \
            < /docker-entrypoint-initdb.d/quotation.sql || true
    fi
    if [ -f /docker-entrypoint-initdb.d/tabelas-fiscais.sql ]; then
        echo "Aplicando as tabelas fiscais novas"
        mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" "${MARIADB_DATABASE:-fixar}" \
            < /docker-entrypoint-initdb.d/tabelas-fiscais.sql || true
    fi
    if [ -f /docker-entrypoint-initdb.d/usuario-vendedor.sql ]; then
        echo "Aplicando o usuário de teste vendedor"
        mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" "${MARIADB_DATABASE:-fixar}" \
            < /docker-entrypoint-initdb.d/usuario-vendedor.sql || true
    fi
    if [ "$ja_tinha_dados" -eq 1 ]; then
        echo "Volume já tinha dados; aplicando rotinas ausentes"
        bash /docker-entrypoint-initdb.d/zz-rotinas.sh || true
        echo "Volume já tinha dados; completando UF, Cidade, País e situações tributárias"
        mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" "${MARIADB_DATABASE:-fixar}" \
            < /docker-entrypoint-initdb.d/geografia-e-tributos.sql || true
        echo "Volume já tinha dados; unificando cidades duplicadas (ERPFX-68)"
        bash /docker-entrypoint-initdb.d/geografia-unificar-cidades.sh || echo "Unificação das cidades falhou" >&2
    else
        echo "Volume novo; as rotinas entram pela inicialização"
    fi
    # As rotinas que mudaram depois que a base nasceu (infra/banco/rotinas-atualizadas.txt).
    echo "Trocando as rotinas atualizadas"
    bash /usr/local/bin/atualizar-rotinas.sh || echo "A troca das rotinas atualizadas falhou" >&2
    echo "Convertendo as tabelas MyISAM para InnoDB"
    bash /usr/local/bin/tabelas-em-innodb.sh || echo "A conversão para InnoDB falhou" >&2
    touch "$marcar"
fi

wait "$pid"
