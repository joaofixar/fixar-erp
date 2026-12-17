#!/usr/bin/env bash
# Carrega no banco do sistema novo (o MariaDB do Coolify) os dumps do baixar.sh.
# Roda no servidor, ao lado do contêiner do banco, a partir de um checkout do repositório.
#
#   ./carregar.sh -c <contêiner do banco> [-d dumps]              prepara e confere
#   ./carregar.sh -c <contêiner do banco> [-d dumps] --aplicar --tudo
#                                                    e grava a carga inteira no banco do sistema
#   ./carregar.sh -c <contêiner do banco> [-d dumps] [--aplicar] d137 d149 ...
#                                                    só essas tabelas (as que faltaram)
#
# Com tabelas na linha de comando, só elas passam pelos passos 1 a 6: o resto do banco do
# sistema fica como está, com o que já foi lançado nele. Só aceita tabela sem recorte (as do
# movimento precisam da carga inteira) e pula o passo 7.
#
# 1. Cria o banco migracao, com as tabelas iguais às do banco do sistema (CREATE TABLE LIKE).
# 2. Carrega nele os dumps, com o nome da tabela em maiúsculas (a produção legada usa t003,
#    o MariaDB usa T003) e sem modo estrito (o legado grava '' em número e enum).
# 3. Roda o recorte.sql no migracao: 3 meses, empresa 1, sem marketplace, inativos, segredos.
# 4. Lista os vínculos que apontam para id inexistente (órfãos), sem parar.
# Com --aplicar:
# 5. Faz backup do banco do sistema (gzip, no diretório de dumps).
# 6. Troca o conteúdo de cada tabela migrada pelo do migracao. Na C007 (usuários), só
#    substitui os ids que vêm: quem já existe no sistema novo e não vem da produção fica.
# 7. Aplica geografia-e-tributos.sql e unificar-cidades.sh (o compose do Coolify não aplica).
# O banco migracao fica para conferência; apague com DROP DATABASE migracao quando quiser.
set -euo pipefail

aqui="$(cd "$(dirname "$0")" && pwd)"
banco_infra="$aqui/../../infra/banco"
dumps="${DESTINO:-$HOME/migracao-dumps}"
conteiner="" aplicar=0 tudo=0 pedidas=()
while [ $# -gt 0 ]; do
    case "$1" in
        -c) conteiner="$2"; shift 2 ;;
        -d) dumps="$2"; shift 2 ;;
        --aplicar) aplicar=1; shift ;;
        --tudo) tudo=1; shift ;;
        -*) echo "uso: $0 -c contêiner [-d dumps] [--aplicar [--tudo]] [tabela ...]" >&2; exit 2 ;;
        *) pedidas+=("${1,,}"); shift ;;
    esac
done
[ -n "$conteiner" ] || { echo "falta -c (docker ps mostra o nome do contêiner do banco)" >&2; exit 2; }
# A carga inteira troca todas as tabelas e os usuários que vêm: só com --tudo escrito. Uma lista
# de tabelas que ficou vazia (variável sem valor num terminal novo) não pode virar carga inteira.
if [ "$aplicar" -eq 1 ] && [ "${#pedidas[@]}" -eq 0 ] && [ "$tudo" -ne 1 ]; then
    echo "--aplicar sem tabelas grava a carga INTEIRA (troca todas as tabelas e a C007)." >&2
    echo "Se é isso mesmo, acrescente --tudo. Se queria só algumas, escreva as tabelas no comando." >&2
    exit 2
fi
[ "$tudo" -eq 1 ] && [ "${#pedidas[@]}" -gt 0 ] && { echo "--tudo não combina com lista de tabelas" >&2; exit 2; }

# A senha de root e o nome do banco estão no ambiente do contêiner: não passam por aqui.
sql() { docker exec -i "$conteiner" sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$@"' sh "$@"; }
banco=$(docker exec "$conteiner" sh -c 'printf %s "${MARIADB_DATABASE:-fixar}"')
sql -N -e "SELECT 1" >/dev/null || { echo "não conectou no banco do contêiner $conteiner" >&2; exit 1; }

mapfile -t tabelas < <( { cat "$aqui/tabelas-inteiras.txt"; cut -f1 "$aqui/filtros-producao.tsv"; } | grep -v '^$' )
maiusc() { printf '%s' "${1^^}"; }

if [ "${#pedidas[@]}" -gt 0 ]; then
    for t in "${pedidas[@]}"; do
        printf '%s\n' "${tabelas[@]}" | grep -qx "$t" || { echo "$t não está na migração (regras.py)" >&2; exit 2; }
        if grep -qiw "$t" "$aqui/recorte.sql"; then
            echo "$t tem recorte no recorte.sql: só vem na carga inteira" >&2; exit 2
        fi
        # Sem dump, o passo 6 esvaziaria a tabela no banco do sistema.
        compgen -G "$dumps/$t/*.sql" >/dev/null || { echo "$t sem dump em $dumps (o caminho está certo?)" >&2; exit 2; }
    done
    tabelas=("${pedidas[@]}")
    echo "Só as tabelas: ${tabelas[*]}"
fi

echo "== 1. Banco migracao (estrutura igual à do $banco)"
{
    echo "DROP DATABASE IF EXISTS migracao; CREATE DATABASE migracao;"
    for t in "${tabelas[@]}"; do echo "CREATE TABLE migracao.$(maiusc "$t") LIKE \`$banco\`.$(maiusc "$t");"; done
} | sql

echo "== 2. Carga dos dumps de $dumps"
for t in "${tabelas[@]}"; do
    if ! compgen -G "$dumps/$t/*.sql" >/dev/null; then echo "  $t: sem dump"; continue; fi
    # A produção tem colunas que o sistema novo não tem (as do IBS, por exemplo). Entram no
    # migracao como texto, para o INSERT do dump passar, e ficam fora da gravação (passo 6).
    colunas=$(grep -h -m1 -oE '^INSERT INTO `[^`]+` \([^)]*\)' "$dumps/$t"/*.sql \
        | sed -E 's/^[^(]*\(//; s/\)$//; s/`//g; s/, /\n/g' | awk '!v[$0]++' || true)
    existentes=$(sql -N -e "SELECT column_name FROM information_schema.columns WHERE table_schema = 'migracao' AND table_name = '$(maiusc "$t")'")
    faltam=$(awk 'NR == FNR { e[tolower($0)] = 1; next } $0 != "" && !e[tolower($0)]' <(printf '%s\n' "$existentes") <(printf '%s\n' "$colunas"))
    if [ -n "$faltam" ]; then
        echo "  $t: fora da gravação, o $banco não tem: $(printf '%s ' $faltam)"
        printf '%s\n' "$faltam" | awk -v T="$(maiusc "$t")" '{ printf "ALTER TABLE migracao.%s ADD COLUMN `%s` LONGTEXT NULL;\n", T, $0 }' | sql
    fi
    # O índice único do sistema que a produção não respeita (IDX_T005A_T005_IX, o código de
    # barras da D001...) vira índice comum no migracao, para a carga passar. O passo 3 vê se
    # sobrou repetida depois do recorte.
    unicos=$(sql -N -e "SELECT index_name, GROUP_CONCAT(CONCAT('\`', column_name, '\`') ORDER BY seq_in_index)
          FROM information_schema.statistics
         WHERE table_schema = 'migracao' AND table_name = '$(maiusc "$t")' AND non_unique = 0 AND index_name <> 'PRIMARY'
         GROUP BY index_name")
    while IFS=$'\t' read -r indice cols_indice; do
        [ -n "$indice" ] || continue
        sql -e "ALTER TABLE migracao.$(maiusc "$t") DROP INDEX \`$indice\`, ADD INDEX \`$indice\` ($cols_indice)" </dev/null
    done <<<"$unicos"
    {
        echo "SET SESSION sql_mode=''; SET FOREIGN_KEY_CHECKS=0; SET UNIQUE_CHECKS=0;"
        # O mysqldump escreve INSERT, LOCK e ALTER com o nome da produção (minúsculo).
        cat "$dumps/$t"/*.sql | sed -E 's/^(INSERT INTO|LOCK TABLES|\/\*!40000 ALTER TABLE) `([a-z][a-z0-9_]*)`/\1 `\U\2`/'
    } | sql migracao
    printf '  %-6s %s linhas\n' "$t" "$(sql -N migracao -e "SELECT COUNT(*) FROM $(maiusc "$t")")"
done

echo "== 3. Recorte"
if [ "${#pedidas[@]}" -gt 0 ]; then
    echo "  (só tabelas sem recorte: nada a cortar)"
else
    sql migracao <"$aqui/recorte.sql"
fi
for t in "${tabelas[@]}"; do
    printf '  %-6s %s linhas\n' "$t" "$(sql -N migracao -e "SELECT COUNT(*) FROM $(maiusc "$t")")"
done
# Nenhuma linha sai por repetir um índice único: a produção funciona com elas. No banco do
# sistema, o índice que elas repetem vira índice comum, com o mesmo nome (o
# aplicar-estrutura-ausente.sh procura pelo nome e não o recria).
rebaixar=()
for t in "${tabelas[@]}"; do
    T=$(maiusc "$t")
    while IFS=$'\t' read -r indice cols_indice; do
        [ -n "$indice" ] || continue
        igual=$(printf '%s\n' "$cols_indice" | tr ',' '\n' | awk '{ printf "%sy.%s = x.%s", (NR > 1 ? " AND " : ""), $0, $0 }')
        n=$(sql -N migracao -e "SELECT COUNT(DISTINCT x.${T}_Id) FROM $T x JOIN $T y ON $igual AND y.${T}_Id < x.${T}_Id" </dev/null)
        [ "$n" -eq 0 ] && continue
        echo "  $t: $n linhas repetem $indice; no $banco ele vira índice comum"
        rebaixar+=("ALTER TABLE \`$banco\`.$T DROP INDEX \`$indice\`, ADD INDEX \`$indice\` ($cols_indice);")
    done < <(sql -N -e "SELECT index_name, GROUP_CONCAT(CONCAT('\`', column_name, '\`') ORDER BY seq_in_index)
          FROM information_schema.statistics
         WHERE table_schema = '$banco' AND table_name = '$T' AND non_unique = 0 AND index_name <> 'PRIMARY'
         GROUP BY index_name" </dev/null)
done

echo "== 4. Órfãos (vínculo para id que não veio; o que é anterior aos 3 meses aparece aqui)"
lista=$(printf "'%s'," "${tabelas[@]^^}"); lista="${lista%,}"
consultas=$(sql -N migracao -e "
    SELECT CONCAT('SELECT ''', c.table_name, '.', c.column_name, ' -> ', t.table_name, ''' v, COUNT(*) n FROM ',
                  c.table_name, ' x LEFT JOIN ', t.table_name, ' y ON y.', t.table_name, '_Id = x.', c.column_name,
                  ' WHERE x.', c.column_name, ' > 0 AND y.', t.table_name, '_Id IS NULL')
      FROM information_schema.columns c
      JOIN information_schema.tables t
        ON t.table_schema = 'migracao' AND t.table_name IN ($lista)
       AND c.column_name REGEXP CONCAT('^[A-Z0-9]+_', t.table_name, '_Id(_.*)?\$')
     WHERE c.table_schema = 'migracao' AND c.table_name IN ($lista)
       AND c.column_name <> CONCAT(c.table_name, '_Id')")
while read -r q; do
    [ -n "$q" ] || continue
    # </dev/null: o docker exec -i leria o resto da lista que alimenta este while.
    sql -N migracao -e "$q" </dev/null | awk -F'\t' '$2 > 0 { printf "  %-50s %s\n", $1, $2 }'
done <<<"$consultas"

if [ "$aplicar" -ne 1 ]; then
    echo; echo "Preparado e conferido no banco migracao. Nada foi gravado no $banco."
    echo "Para gravar: $0 -c $conteiner -d $dumps --aplicar ${pedidas[*]:---tudo}"
    exit 0
fi

copia="$dumps/backup-$banco-$(date +%Y%m%d-%H%M%S).sql.gz"
echo "== 5. Backup do $banco em $copia"
docker exec "$conteiner" sh -c 'exec mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" --single-transaction --routines --events --triggers --hex-blob "$1"' sh "$banco" | gzip >"$copia"
[ "$(gzip -dc "$copia" | tail -1 | grep -c 'Dump completed')" -eq 1 ] || { echo "backup incompleto; nada foi gravado" >&2; exit 1; }

echo "== 6. Gravação no $banco"
# Só as colunas que o banco do sistema tem: o migracao pode ter as a mais do passo 2.
declare -A cols
for t in "${tabelas[@]}"; do
    T=$(maiusc "$t")
    cols[$T]=$(sql -N -e "SET SESSION group_concat_max_len = 1000000;
        SELECT GROUP_CONCAT(CONCAT('\`', column_name, '\`') ORDER BY ordinal_position)
          FROM information_schema.columns WHERE table_schema = '$banco' AND table_name = '$T'")
done
{
    echo "SET SESSION sql_mode=''; SET FOREIGN_KEY_CHECKS=0;"
    for a in "${rebaixar[@]}"; do echo "$a"; done
    for t in "${tabelas[@]}"; do
        T=$(maiusc "$t"); c="${cols[$T]}"
        if [ "$T" = "C007" ]; then
            echo "REPLACE INTO \`$banco\`.C007 ($c) SELECT $c FROM migracao.C007;"
        else
            echo "DELETE FROM \`$banco\`.$T; INSERT INTO \`$banco\`.$T ($c) SELECT $c FROM migracao.$T;"
        fi
    done
} | sql

if [ "${#pedidas[@]}" -gt 0 ]; then
    echo; echo "Gravado no $banco: ${tabelas[*]}. Backup: $copia"
    exit 0
fi

echo "== 7. Geografia e cidades"
sql "$banco" <"$banco_infra/geografia-e-tributos.sql"
docker exec "$conteiner" mkdir -p /tmp/migracao-cidades
docker cp "$banco_infra/de-para-cidades.csv" "$conteiner:/tmp/migracao-cidades/"
docker cp "$banco_infra/correcoes-cidade-d024.csv" "$conteiner:/tmp/migracao-cidades/"
docker cp "$banco_infra/unificar-cidades.sh" "$conteiner:/tmp/migracao-cidades/"
docker exec -e CIDADES_DADOS=/tmp/migracao-cidades "$conteiner" bash /tmp/migracao-cidades/unificar-cidades.sh

echo; echo "Gravado no $banco. Backup: $copia"
echo "Falta: senha dos vendedores (a C007 chega sem senha) e a empresa 1 em homologação."
