#!/bin/bash
# As tabelas MyISAM do Hardness passam para InnoDB (77 na fotografia, entre elas T004, os itens
# do orçamento, e C007, os usuários). MyISAM ignora transação: quando uma gravação do fx falha no
# meio, o desfazer volta o que foi para tabela InnoDB e deixa o que foi para MyISAM. MyISAM
# também trava a tabela inteira a cada gravação. Nenhuma delas usa FULLTEXT nem AUTO_INCREMENT
# em chave composta, que o InnoDB não aceita.
# Só mexe no que ainda é MyISAM, então roda a cada subida e pega também tabela que a estrutura
# do Hardness criar como MyISAM. Uma tabela que falhar não segura as outras nem a subida.
set -uo pipefail

tabelas_em_innodb() {
    local banco="${MARIADB_DATABASE:-fixar}"
    local usuario="${MARIADB_ROTINA_USUARIO:-root}"
    local senha="${MARIADB_ROOT_PASSWORD:-}"
    local host="${MARIADB_HOST:-}"
    local conexao=(-u"$usuario")
    local tabelas tabela convertidas=0 falhas=0

    if [ -n "$host" ]; then
        conexao+=(-h"$host")
    fi
    if [ -n "$senha" ]; then
        conexao+=(-p"$senha")
    fi

    tabelas=$(mariadb "${conexao[@]}" -N -B -e "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = '${banco}' AND TABLE_TYPE = 'BASE TABLE' AND ENGINE = 'MyISAM' ORDER BY TABLE_NAME") || {
        echo "nao foi possivel listar as tabelas MyISAM" >&2
        return 1
    }
    for tabela in $tabelas; do
        # O modo do Hardness: data zerada e afins não barram a cópia da tabela.
        if mariadb "${conexao[@]}" "$banco" -e "SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'; ALTER TABLE \`${tabela}\` ENGINE = InnoDB"; then
            convertidas=$((convertidas + 1))
        else
            echo "a tabela ${tabela} ficou em MyISAM" >&2
            falhas=$((falhas + 1))
        fi
    done
    echo "tabelas MyISAM convertidas para InnoDB: ${convertidas}; falharam: ${falhas}"
}

tabelas_em_innodb
