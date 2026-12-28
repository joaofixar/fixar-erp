<?php

namespace Fx\Dominio\Acesso;

use Fx\Framework\Banco\Conexao;

/**
 * As tabelas do acesso próprio (docs/adr/0061). O banco as cria na subida (infra/banco/acessos.sql,
 * o mesmo texto); aqui ficam para o caso de o deploy trocar só o web. O teste dominio-acesso
 * confere que os dois textos batem.
 */
final class Estrutura
{
    /** @var list<string> */
    public const TABELAS = array(
        'CREATE TABLE IF NOT EXISTS fx_usuario (
  id int unsigned NOT NULL,
  login varchar(40) NOT NULL,
  nome varchar(60) NOT NULL DEFAULT \'\',
  primeiro_nome varchar(30) NOT NULL DEFAULT \'\',
  email varchar(200) NOT NULL DEFAULT \'\',
  cargo varchar(40) NOT NULL DEFAULT \'\',
  senha varchar(255) NOT NULL DEFAULT \'\',
  senhas_anteriores varchar(800) NOT NULL DEFAULT \'[]\',
  senha_alterada_em date DEFAULT NULL,
  senha_nao_expira tinyint(1) NOT NULL DEFAULT 0,
  ativo tinyint(1) NOT NULL DEFAULT 1,
  administrador tinyint(1) NOT NULL DEFAULT 0,
  conta varchar(12) NOT NULL DEFAULT \'pessoa\',
  hora_inicio time DEFAULT NULL,
  hora_fim time DEFAULT NULL,
  ip_acesso varchar(200) NOT NULL DEFAULT \'\',
  dias_nao_uteis tinyint(1) NOT NULL DEFAULT 1,
  calendario int DEFAULT NULL,
  ultimo_acesso datetime DEFAULT NULL,
  alterado_em datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id),
  KEY login (login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS fx_usuario_empresa (
  usuario int unsigned NOT NULL,
  empresa int unsigned NOT NULL,
  perfil int unsigned NOT NULL,
  ordem int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (usuario, empresa),
  KEY perfil (perfil)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS fx_perfil (
  id int unsigned NOT NULL,
  nome varchar(60) NOT NULL DEFAULT \'\',
  descricao varchar(300) NOT NULL DEFAULT \'\',
  administrador tinyint(1) NOT NULL DEFAULT 0,
  visibilidade varchar(10) NOT NULL DEFAULT \'todos\',
  alterado_em datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS fx_perfil_permissao (
  perfil int unsigned NOT NULL,
  permissao varchar(80) NOT NULL,
  PRIMARY KEY (perfil, permissao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS fx_usuario_comercial (
  usuario int unsigned NOT NULL,
  tipo varchar(12) NOT NULL DEFAULT \'\',
  supervisor int unsigned DEFAULT NULL,
  substituto int unsigned DEFAULT NULL,
  cota_mensal decimal(15,2) NOT NULL DEFAULT 0.00,
  cota_diaria decimal(15,2) NOT NULL DEFAULT 0.00,
  comissao decimal(5,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS fx_acesso_estado (
  chave varchar(40) NOT NULL,
  valor varchar(200) NOT NULL DEFAULT \'\',
  alterado_em datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS fx_equipe (
  id int unsigned NOT NULL AUTO_INCREMENT,
  nome varchar(60) NOT NULL,
  ativo tinyint(1) NOT NULL DEFAULT 1,
  alterado_em datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS fx_equipe_membro (
  equipe int unsigned NOT NULL,
  usuario int unsigned NOT NULL,
  papel varchar(12) NOT NULL DEFAULT \'vendedor\',
  PRIMARY KEY (equipe, usuario),
  KEY usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS fx_acesso_historico (
  id int unsigned NOT NULL AUTO_INCREMENT,
  quando datetime NOT NULL DEFAULT current_timestamp(),
  autor int unsigned NOT NULL DEFAULT 0,
  alvo varchar(10) NOT NULL,
  alvo_id int unsigned NOT NULL,
  acao varchar(60) NOT NULL,
  detalhe varchar(2000) NOT NULL DEFAULT \'\',
  PRIMARY KEY (id),
  KEY alvo (alvo, alvo_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS fx_senha_recuperacao (
  id int unsigned NOT NULL AUTO_INCREMENT,
  usuario int unsigned NOT NULL,
  resumo char(64) NOT NULL,
  conta char(64) NOT NULL,
  criada_em datetime NOT NULL DEFAULT current_timestamp(),
  vence_em datetime NOT NULL,
  usada_em datetime DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY resumo (resumo),
  KEY usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
    );

    private static bool $garantida = false;

    /** Cria o que falta. Uma vez por requisição; false se o banco recusou. */
    public static function garantir(Conexao $banco): bool
    {
        if (self::$garantida) {
            return true;
        }
        foreach (self::TABELAS as $sql) {
            if ($banco->executar($sql) === false) {
                error_log('[fx acesso] não criou a tabela: ' . $banco->erro());
                return false;
            }
        }
        self::$garantida = true;
        return true;
    }

    /** Para os testes: a próxima chamada volta a criar. */
    public static function esquecer(): void
    {
        self::$garantida = false;
    }
}
