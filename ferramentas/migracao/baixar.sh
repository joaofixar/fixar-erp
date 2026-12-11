#!/usr/bin/env bash
# Baixa da produção legada os dados da migração. Só leitura: mysqldump com o usuário readonly.
# Roda em qualquer Linux com Docker (o servidor do Coolify ou o WSL). O mysqldump é o da
# imagem mysql:5.7: o mariadb-dump 11 consulta colunas que o MySQL antigo da produção não tem.
#
#   ./baixar.sh -s <servidor da produção> -u <usuário readonly> -b <banco> [-p 3306] [-d destino] [tabela ...]
#
# A senha vem de MYSQL_PWD ou é pedida sem eco. A produção derruba consulta longa (erro 2013),
# então nada sai numa consulta só:
# - tabela pequena (tabelas-inteiras.txt): inteira, em pedaços pela faixa da chave <T>_Id;
# - tabela grande (filtros-producao.tsv): a lista de pais (conjuntos.tsv) sai uma vez e fica em
#   _conjuntos/; os itens saem por lote de pais, pelo índice.
# Pedaço que cai é tentado de novo. Rodar outra vez continua de onde parou: o que já está no
# destino não se baixa de novo. Para começar do zero, apague o destino.
set -euo pipefail

aqui="$(cd "$(dirname "$0")" && pwd)"
porta=3306
destino="${DESTINO:-$HOME/migracao-dumps}"
servidor="" usuario="" banco=""
while getopts "s:u:b:p:d:" o; do
    case "$o" in
        s) servidor="$OPTARG" ;; u) usuario="$OPTARG" ;; b) banco="$OPTARG" ;;
        p) porta="$OPTARG" ;; d) destino="$OPTARG" ;;
        *) echo "uso: $0 -s servidor -u usuario -b banco [-p porta] [-d destino] [tabela ...]" >&2; exit 2 ;;
    esac
done
shift $((OPTIND - 1))
[ -n "$servidor" ] && [ -n "$usuario" ] && [ -n "$banco" ] || { echo "faltam -s, -u ou -b" >&2; exit 2; }
pedidas=" ${*,,} "

tentativas=4
pedaco_padrao=20000
declare -A pedaco=([d009]=10000)
imagem=mysql:5.7
dono="$(id -u):$(id -g)"

if [ -z "${MYSQL_PWD:-}" ]; then
    read -rsp "Senha de $usuario: " MYSQL_PWD; echo
fi
export MYSQL_PWD
echo "Senha recebida com ${#MYSQL_PWD} caracteres."
mkdir -p "$destino/_conjuntos"

conexao=(-h "$servidor" -P "$porta" -u "$usuario" --compress)

consulta() { # sql -> linhas; tenta de novo se a conexão cair
    local i
    for i in $(seq 1 "$tentativas"); do
        if docker run --rm -e MYSQL_PWD "$imagem" mysql "${conexao[@]}" -N -B -e "$1" "$banco" 2>/tmp/migracao-erro.$$; then
            return 0
        fi
        echo "  tentativa $i: $(grep -v 'Using a password' /tmp/migracao-erro.$$ | tail -1)" >&2
        sleep $((5 * i))
    done
    return 1
}

despeja() { # tabela, where, arquivo relativo ao destino
    local t="$1" onde="$2" arq="$3" i
    [ -s "$destino/$arq" ] && return 0
    for i in $(seq 1 "$tentativas"); do
        if docker run --rm --user "$dono" -e MYSQL_PWD -v "$destino:/saida" "$imagem" \
            mysqldump "${conexao[@]}" --skip-lock-tables --no-create-info --skip-triggers \
            --complete-insert --hex-blob --default-character-set=utf8mb4 \
            "--where=$onde" "--result-file=/saida/$arq.parcial" "$banco" "$t" 2>/tmp/migracao-erro.$$; then
            mv "$destino/$arq.parcial" "$destino/$arq"
            return 0
        fi
        echo >&2
        echo "  $arq, tentativa $i: $(grep -v 'Using a password' /tmp/migracao-erro.$$ | tail -1)" >&2
        sleep $((5 * i))
    done
    return 1
}

quer() { [ "$pedidas" = "  " ] || [[ "$pedidas" == *" $1 "* ]]; }

consulta "SELECT 1" >/dev/null || { echo "Não conectou com esse usuário e senha."; exit 1; }
echo "Conexão ok. Destino: $destino"

falhas=()

# Tabelas pequenas: inteiras, em pedaços pela faixa da chave.
while read -r t; do
    [ -n "$t" ] && quer "$t" || continue
    inicio=$SECONDS
    pk="${t^^}_Id"
    n="${pedaco[$t]:-$pedaco_padrao}"
    mkdir -p "$destino/$t"
    if ! faixa=$(consulta "SELECT IFNULL(MIN($pk),0), IFNULL(MAX($pk),-1), COUNT(*) FROM $t"); then
        echo "$t  FALHOU ao ler a faixa"; falhas+=("$t"); continue
    fi
    read -r min max total <<<"$faixa"
    if [ "$total" -eq 0 ]; then echo "$t  vazia"; continue; fi
    erro=0
    if [ "$total" -le "$n" ]; then
        # Cabe num pedaço: uma consulta, sem depender de como os ids se espalham.
        # Mesmo nome do primeiro pedaço: um download anterior da tabela inteira é aproveitado.
        despeja "$t" "1=1" "$t/$t.000000.sql" || erro=1
        pedacos=1
    else
        pedacos=$(( (max - min) / n + 1 ))
        for ((k = 0; k < pedacos; k++)); do
            a=$((min + k * n)); b=$((a + n - 1))
            printf '\r%-6s pedaço %d/%d   ' "$t" $((k + 1)) "$pedacos"
            despeja "$t" "$pk BETWEEN $a AND $b" "$(printf '%s/%s.%06d.sql' "$t" "$t" "$k")" || { erro=1; break; }
        done
    fi
    if [ "$erro" -ne 0 ]; then echo; echo "$t  FALHOU (rode de novo para continuar)"; falhas+=("$t"); continue; fi
    printf '\r%-6s %d linhas, %d pedaços, %s em %d s          \n' "$t" "$total" "$pedacos" \
        "$(du -sh "$destino/$t" | cut -f1)" $((SECONDS - inicio))
done <"$aqui/tabelas-inteiras.txt"

# Tabelas grandes: a lista de pais sai uma vez; os itens saem por lote de pais.
while IFS=$'\t' read -r t conj n molde; do
    [ -n "$t" ] && quer "$t" || continue
    inicio=$SECONDS
    lista="$destino/_conjuntos/$conj.txt"
    if [ ! -s "$lista" ]; then
        printf '%-6s calculando os pais (%s) na produção...' "$t" "$conj"
        sql=$(awk -F'\t' -v c="$conj" '$1 == c { print $2 }' "$aqui/conjuntos.tsv")
        if ! consulta "$sql" >"$lista.parcial"; then echo " FALHOU"; falhas+=("$t"); continue; fi
        mv "$lista.parcial" "$lista"
        echo " $(wc -l <"$lista") ids"
    fi
    mkdir -p "$destino/$t"
    pais=$(wc -l <"$lista")
    if [ "$pais" -eq 0 ]; then echo "$t  nenhum pai"; continue; fi
    lotes=$(( (pais + n - 1) / n ))
    erro=0
    for ((k = 0; k < lotes; k++)); do
        ids=$(sed -n "$((k * n + 1)),$(((k + 1) * n))p" "$lista" | paste -sd,)
        printf '\r%-6s lote %d/%d   ' "$t" $((k + 1)) "$lotes"
        despeja "$t" "${molde//\{ids\}/$ids}" "$(printf '%s/%s.%06d.sql' "$t" "$t" "$k")" || { erro=1; break; }
    done
    if [ "$erro" -ne 0 ]; then echo; echo "$t  FALHOU (rode de novo para continuar)"; falhas+=("$t"); continue; fi
    printf '\r%-6s %d pais, %d lotes, %s em %d s          \n' "$t" "$pais" "$lotes" \
        "$(du -sh "$destino/$t" | cut -f1)" $((SECONDS - inicio))
done <"$aqui/filtros-producao.tsv"

rm -f /tmp/migracao-erro.$$
if [ "${#falhas[@]}" -gt 0 ]; then
    echo; echo "Falharam: ${falhas[*]}. Rode o mesmo comando de novo: ele continua de onde parou."
    exit 1
fi
echo; echo "Tudo baixado em $destino"
