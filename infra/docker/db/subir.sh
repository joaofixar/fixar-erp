#!/bin/bash
# Sobe o MariaDB. Se a empresa ainda não está no volume, carrega a
# fotografia e em seguida as rotinas que a lista do Hardness pede.
set -euo pipefail

marcar="/tmp/rotinas-aplicadas"
pid=0
banco="${MARIADB_DATABASE:-fixar}"

encerrar() {
    if [ "$pid" -ne 0 ] && kill -0 "$pid" 2>/dev/null; then
        kill -TERM "$pid" 2>/dev/null || true
        wait "$pid" 2>/dev/null || true
    fi
    exit 0
}
trap encerrar TERM INT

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
    existe=$(mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${banco}' AND table_name='C004'")
    existe=$(printf '%s' "$existe" | tr -d '[:space:]')
    if [ "$existe" = "0" ]; then
        echo "C004 ausente; carregando a fotografia"
        mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" "$banco" < /semente/fotografia.sql
    else
        echo "C004 presente; a fotografia fica como está"
    fi
    echo "Aplicando colunas e índices ausentes"
    bash /usr/local/bin/aplicar-estrutura-ausente.sh
    echo "Aplicando rotinas ausentes"
    bash /usr/local/bin/aplicar-rotinas-ausentes.sh
    # As rotinas que mudaram depois que a base nasceu (infra/banco/rotinas-atualizadas.txt).
    echo "Trocando as rotinas atualizadas"
    bash /usr/local/bin/atualizar-rotinas.sh || echo "a troca das rotinas atualizadas falhou" >&2
    # Rotinas e gatilhos com o sql_mode do Hardness (NO_ENGINE_SUBSTITUTION), não o estrito.
    echo "Ajustando o modo das rotinas e gatilhos"
    bash /usr/local/bin/rotinas-sem-modo-estrito.sh || echo "o ajuste do modo das rotinas falhou" >&2
    # MyISAM ignora transação e trava a tabela inteira: as que restam viram InnoDB. Na primeira
    # subida com este passo a conversão leva alguns minutos; depois, só confere.
    echo "Convertendo as tabelas MyISAM para InnoDB"
    bash /usr/local/bin/tabelas-em-innodb.sh || echo "a conversão para InnoDB falhou" >&2
    # As tabelas do sistema novo: sem elas o orçamento e o pedido não abrem (as condições de
    # pagamento), a grade não guarda o arranjo, a ficha do produto não lista as fotos do R2 e o sino
    # fica sem notificações. Os
    # scripts só criam o que falta e só carregam as faixas com o cadastro vazio, então rodam em
    # toda subida.
    for semente in condicoes-de-pagamento arranjo-da-grade fotos-do-produto notificacoes acessos email quotation tabelas-fiscais; do
        echo "Aplicando ${semente}"
        mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" "$banco" < "/semente/${semente}.sql"
    done
    # O banco `global` do Hardness: a fila de transmissão da NF-e (infra/banco/global.sql),
    # que o serviço nfe lê. Uma falha aqui não segura a subida: só a transmissão fica parada.
    echo "Aplicando o banco global (fila da NF-e)"
    if mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" < /semente/global.sql; then
        mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" \
            -e "GRANT ALL PRIVILEGES ON \`global\`.* TO '${MARIADB_USER:-fixar}'@'%'; FLUSH PRIVILEGES;" \
            || echo "a permissão no banco global falhou" >&2
    else
        echo "o banco global falhou; a NF-e não transmite" >&2
    fi
    touch "$marcar"
fi

wait "$pid"
