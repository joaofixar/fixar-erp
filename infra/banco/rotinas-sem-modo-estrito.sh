#!/bin/bash
# As rotinas e os gatilhos guardam o sql_mode da sessão que os criou e rodam sempre com ele.
# Criados na MariaDB nova, ficaram com STRICT_TRANS_TABLES, e o código do Hardness (escrito
# para NO_ENGINE_SUBSTITUTION, o modo do servidor do Hardness) falha dentro deles: por exemplo,
# D009_IPV_ICMS põe '' numa variável INT e o Atualizar Alíquotas grava o item sem NCM.
# Este passo volta todos ao modo do Hardness. Só mexe no que está diferente; roda a cada subida.
set -uo pipefail

MODO="NO_ENGINE_SUBSTITUTION"

rotinas_sem_modo_estrito() {
    local banco="${MARIADB_DATABASE:-fixar}"
    local usuario="${MARIADB_ROTINA_USUARIO:-root}"
    local senha="${MARIADB_ROOT_PASSWORD:-}"
    local host="${MARIADB_HOST:-}"
    local conexao=(-u"$usuario")
    local gatilhos tmp

    if [ -n "$host" ]; then
        conexao+=(-h"$host")
    fi
    if [ -n "$senha" ]; then
        conexao+=(-p"$senha")
    fi

    # Funções e procedimentos: o modo fica na mysql.proc. Conexão nova já lê o valor novo.
    if ! mariadb "${conexao[@]}" -N -B -e "UPDATE mysql.proc SET sql_mode = '${MODO}' WHERE db = '${banco}' AND sql_mode <> '${MODO}'; SELECT ROW_COUNT();"; then
        echo "nao foi possivel ajustar o modo das rotinas" >&2
        return 1
    fi

    # Gatilhos: só recriando. O dump já traz DROP + CREATE de cada um, com o modo dele;
    # troca-se só o modo e aplica-se de volta.
    gatilhos=$(mariadb "${conexao[@]}" -N -B -e "SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = '${banco}' AND SQL_MODE <> '${MODO}'") || return 1
    gatilhos=$(printf '%s' "$gatilhos" | tr -d '[:space:]')
    echo "gatilhos com outro modo: ${gatilhos}"
    if [ "$gatilhos" = "0" ]; then
        return 0
    fi
    tmp=$(mktemp)
    if ! mariadb-dump "${conexao[@]}" --no-data --no-create-info --skip-opt --skip-comments \
        --triggers --add-drop-trigger --skip-routines "$banco" > "$tmp"; then
        echo "nao foi possivel ler os gatilhos" >&2
        rm -f "$tmp"
        return 1
    fi
    sed -i "s/^\/\*!50003 SET sql_mode *= *'[^']*' \*\/ ;$/\/*!50003 SET sql_mode = '${MODO}' *\/ ;/" "$tmp"
    if ! mariadb "${conexao[@]}" "$banco" < "$tmp"; then
        # O arquivo fica para recriar à mão o que o DROP tirou.
        echo "falha ao recriar os gatilhos; dump em ${tmp}" >&2
        return 1
    fi
    rm -f "$tmp"
}

rotinas_sem_modo_estrito
