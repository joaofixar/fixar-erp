#!/bin/bash
# Unifica as cidades duplicadas do D020 na Base local (ERPFX-68, ADR 0012).
# Roda depois do geografia-e-tributos.sql, no volume novo e a cada subida do
# volume que já tem dados: aquele arquivo usa INSERT IGNORE e devolveria os
# ids que saem, então este passo precisa ser repetível.
# Só escreve na Base local. A produção é só consulta e nunca passa por aqui.
#
# 1. Troca, em toda coluna *_D020_Id, o id que sai pelo id que fica
#    (infra/banco/de-para-cidades.csv).
# 2. Corrige a cidade dos Clientes do id 99 pelo CEP
#    (infra/banco/correcoes-cidade-d024.csv) e grava o estado da cidade nova,
#    listando as linhas em que o estado mudou.
# 3. Remove do D020 os ids que saem, com ou sem par, se ninguém mais apontar
#    para eles.
# 4. Preenche D020_D018_Id das cidades sem par a partir da UF em texto e
#    lista as que não têm UF em texto.
# O docker-entrypoint-initdb.d faz source de .sh sem bit de execução; roda à parte
# para o set -e daqui não valer para o entrypoint.
if [ "${BASH_SOURCE[0]}" != "$0" ]; then
    bash "${BASH_SOURCE[0]}"
    return $?
fi
set -euo pipefail

dados="${CIDADES_DADOS:-/dados}"
banco="${MARIADB_DATABASE:-fixar}"
sql() { mariadb --protocol=socket -uroot -hlocalhost -p"${MARIADB_ROOT_PASSWORD:-}" "$banco" "$@"; }

valores() { # arquivo, colunas -> "(a,b),(c,d)"; vazio vira NULL
    awk -F';' -v n="$2" 'NR>1 && $1!="" {
        sub(/\r$/, "");
        linha="(";
        for (i=1; i<=n; i++) linha=linha (i>1?",":"") ($i==""?"NULL":$i+0);
        print linha ")"
    }' "$1" | paste -sd,
}

de_para=$(valores "$dados/de-para-cidades.csv" 2)
correcoes=$(valores "$dados/correcoes-cidade-d024.csv" 2)

# Nome real das tabelas: na produção (e no dump dela) vêm em minúsculas.
tabela() {
    sql -N -e "SELECT TABLE_NAME FROM information_schema.TABLES
                WHERE TABLE_SCHEMA = DATABASE() AND UPPER(TABLE_NAME) = '$1' LIMIT 1"
}
T018=$(tabela D018); T020=$(tabela D020); T024=$(tabela D024)
for t in "$T018" "$T020" "$T024"; do
    [ -n "$t" ] || { echo "Tabela D018, D020 ou D024 ausente" >&2; exit 1; }
done

colunas=$(sql -N -e "
    SELECT CONCAT(c.TABLE_NAME, ' ', c.COLUMN_NAME)
      FROM information_schema.COLUMNS c
      JOIN information_schema.TABLES t
        ON t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME
     WHERE c.TABLE_SCHEMA = DATABASE()
       AND t.TABLE_TYPE = 'BASE TABLE'
       AND c.COLUMN_NAME LIKE '%\_D020\_Id'
       AND UPPER(c.TABLE_NAME) <> 'D020'")

# Ensaio só é seguro se tudo o que o script toca desfaz no ROLLBACK (InnoDB).
# Na produção o c007 (Usuário) é MyISAM; não convertemos, o ensaio para antes.
if [ "${CIDADES_ENSAIO:-0}" = "1" ]; then
    lista=$( { echo "$colunas" | cut -d' ' -f1; echo "$T020"; echo "$T024"; } \
             | sort -u | sed "/^$/d; s/.*/'&'/" | paste -sd, )
    sem_transacao=$(sql -N -e "SELECT GROUP_CONCAT(CONCAT(TABLE_NAME, ' (', ENGINE, ')'))
                                 FROM information_schema.TABLES
                                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($lista)
                                  AND ENGINE <> 'InnoDB'")
    if [ -n "$sem_transacao" ] && [ "$sem_transacao" != "NULL" ]; then
        echo "Ensaio cancelado antes de qualquer UPDATE: o ROLLBACK não desfaz $sem_transacao" >&2
        exit 1
    fi
fi

{
    echo "SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';"
    echo "CREATE TEMPORARY TABLE de_para (sai INT UNSIGNED PRIMARY KEY, fica INT UNSIGNED NULL);"
    [ -z "$de_para" ] || echo "INSERT INTO de_para VALUES $de_para;"
    echo "CREATE TEMPORARY TABLE correcoes (cliente INT UNSIGNED PRIMARY KEY, cidade INT UNSIGNED NOT NULL);"
    [ -z "$correcoes" ] || echo "INSERT INTO correcoes VALUES $correcoes;"
    echo "START TRANSACTION;"
    while read -r tabela coluna; do
        [ -n "$tabela" ] || continue
        echo "UPDATE \`$tabela\` x JOIN de_para p ON x.\`$coluna\` = p.sai SET x.\`$coluna\` = p.fica WHERE p.fica IS NOT NULL;"
    done <<< "$colunas"
    echo "SELECT 'estado mudou' AS aviso, x.D024_Id, x.D024_D018_Id AS antes, d.D020_D018_Id AS depois
            FROM \`$T024\` x JOIN correcoes c ON c.cliente = x.D024_Id JOIN \`$T020\` d ON d.D020_Id = c.cidade
           WHERE x.D024_D018_Id <> d.D020_D018_Id;"
    echo "UPDATE \`$T024\` x JOIN correcoes c ON c.cliente = x.D024_Id JOIN \`$T020\` d ON d.D020_Id = c.cidade
             SET x.D024_D020_Id = c.cidade, x.D024_D018_Id = d.D020_D018_Id;"
    echo "CREATE TEMPORARY TABLE presos (sai INT UNSIGNED PRIMARY KEY);"
    while read -r tabela coluna; do
        [ -n "$tabela" ] || continue
        echo "INSERT IGNORE INTO presos SELECT DISTINCT x.\`$coluna\` FROM \`$tabela\` x JOIN de_para p ON x.\`$coluna\` = p.sai;"
    done <<< "$colunas"
    echo "SELECT 'id que sai ainda referenciado, ficou no D020' AS aviso, sai FROM presos;"
    echo "DELETE d FROM \`$T020\` d JOIN de_para p ON d.D020_Id = p.sai LEFT JOIN presos r ON r.sai = p.sai WHERE r.sai IS NULL;"
    echo "UPDATE \`$T020\` d JOIN \`$T018\` u ON u.D018_UF = d.D020_UF SET d.D020_D018_Id = u.D018_Id
           WHERE d.D020_D018_Id = 0 AND d.D020_UF <> '';"
    echo "SELECT 'resultado' AS aviso, (SELECT COUNT(*) FROM \`$T020\`) AS cidades, (SELECT COUNT(*) FROM \`$T020\` WHERE D020_Codigo_IBGE > 0) AS com_ibge;"
    echo "SELECT 'cidade sem UF' AS aviso, D020_Id, D020_Nome_Cidade FROM \`$T020\` WHERE D020_D018_Id = 0;"
    # CIDADES_ENSAIO=1 mostra o resultado e desfaz tudo.
    if [ "${CIDADES_ENSAIO:-0}" = "1" ]; then echo "ROLLBACK;"; else echo "COMMIT;"; fi
} | sql --table