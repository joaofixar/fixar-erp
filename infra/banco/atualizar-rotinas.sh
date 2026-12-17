#!/bin/bash
# Troca na base as rotinas listadas em rotinas-atualizadas.txt quando o arquivo delas muda.
# O aplicar-rotinas-ausentes.sh não mexe na rotina que já existe; esta lista cobre as que o
# sistema novo precisa na versão nova. A troca é CREATE OR REPLACE: se o arquivo falha, a
# rotina antiga continua. O hash do arquivo aplicado fica em fx_rotina_versao, então cada
# arquivo só é aplicado uma vez. Roda em toda subida.
set -uo pipefail

atualizar_rotinas() {
    local lista="${ROTINA_ATUALIZADAS:-/rotinas/atualizadas.txt}"
    local pasta="${ROTINA_SQL:-/rotinas/sql}"
    local banco="${MARIADB_DATABASE:-fixar}"
    local usuario="${MARIADB_ROTINA_USUARIO:-root}"
    local senha="${MARIADB_ROOT_PASSWORD:-}"
    local host="${MARIADB_HOST:-}"
    local conexao=(-u"$usuario")
    local nome arquivo hash gravado tmp trocadas=0 iguais=0 falhas=()

    [ -n "$host" ] && conexao+=(-h"$host")
    [ -n "$senha" ] && conexao+=(-p"$senha")
    if [ ! -f "$lista" ] || [ ! -d "$pasta" ]; then
        echo "lista ou pasta de rotinas ausente (${lista}, ${pasta})" >&2
        return 1
    fi
    case "$banco" in
        *[!A-Za-z0-9_]*) echo "nome de banco recusado" >&2; return 1 ;;
    esac
    if ! mariadb "${conexao[@]}" "$banco" -e "CREATE TABLE IF NOT EXISTS fx_rotina_versao (nome varchar(64) NOT NULL PRIMARY KEY, sha char(64) NOT NULL, aplicada_em datetime NOT NULL) ENGINE=InnoDB"; then
        echo "sem conexao com o banco ${banco}" >&2
        return 1
    fi
    mariadb "${conexao[@]}" -e "SET GLOBAL log_bin_trust_function_creators = 1" >/dev/null 2>&1 || true

    while IFS= read -r nome; do
        nome="${nome%%#*}"
        nome="$(printf '%s' "$nome" | tr -d '[:space:]')"
        [ -n "$nome" ] || continue
        case "$nome" in
            *[!A-Za-z0-9_]*) falhas+=("${nome}: nome recusado"); continue ;;
        esac
        arquivo="${pasta}/${nome}.sql"
        if [ ! -f "$arquivo" ]; then
            falhas+=("${nome}: arquivo ausente")
            continue
        fi
        hash=$(sha256sum "$arquivo" | cut -d' ' -f1)
        gravado=$(mariadb "${conexao[@]}" "$banco" -N -B -e "SELECT sha FROM fx_rotina_versao WHERE nome = '${nome}'" 2>/dev/null | tr -d '[:space:]')
        if [ "$gravado" = "$hash" ]; then
            iguais=$((iguais + 1))
            continue
        fi
        tmp=$(mktemp)
        {
            printf "SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';\nDELIMITER //\n"
            sed '0,/^[[:space:]]*CREATE[[:space:]]\+\(PROCEDURE\|FUNCTION\)/s//CREATE OR REPLACE \1/' "$arquivo"
            printf '\n//\nDELIMITER ;\n'
            printf "INSERT INTO fx_rotina_versao (nome, sha, aplicada_em) VALUES ('%s', '%s', NOW()) ON DUPLICATE KEY UPDATE sha = VALUES(sha), aplicada_em = NOW();\n" "$nome" "$hash"
        } > "$tmp"
        if mariadb "${conexao[@]}" "$banco" < "$tmp" 2>"${tmp}.err"; then
            trocadas=$((trocadas + 1))
        else
            falhas+=("${nome}: $(tr '\n' ' ' < "${tmp}.err")")
        fi
        rm -f "$tmp" "${tmp}.err"
    done < "$lista"

    echo "rotinas trocadas=${trocadas} iguais=${iguais} falhas=${#falhas[@]}"
    if [ "${#falhas[@]}" -gt 0 ]; then
        printf '%s\n' "${falhas[@]}"
    fi
}

atualizar_rotinas
