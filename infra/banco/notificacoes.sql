-- Notificações do sistema novo (docs/adr/0060). Não é tabela do Hardness. A caixa de cada pessoa
-- (fx_notificacao), o que cada uma quer receber além do sino (fx_notificacao_preferencia) e o
-- relógio da vigia, que lê as marcas que o Hardness e o framework põem nos documentos
-- (T003/T005_Flag_Notificacao_*) e as vira em notificação (Fx\Dominio\Notificacoes\Vigia).

CREATE TABLE IF NOT EXISTS fx_notificacao (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  empresa int unsigned NOT NULL,
  usuario int unsigned NOT NULL,
  tipo varchar(40) NOT NULL,
  titulo varchar(200) NOT NULL DEFAULT '',
  detalhe varchar(500) NOT NULL DEFAULT '',
  documento varchar(20) NOT NULL DEFAULT '',
  numero varchar(20) NOT NULL DEFAULT '',
  acoes varchar(1000) NOT NULL DEFAULT '[]',
  criada_em datetime NOT NULL DEFAULT current_timestamp(),
  lida_em datetime DEFAULT NULL,
  PRIMARY KEY (id),
  KEY caixa (usuario, empresa, id),
  KEY nao_lidas (usuario, empresa, lida_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fx_notificacao_preferencia (
  usuario int unsigned NOT NULL,
  tipo varchar(40) NOT NULL,
  tela tinyint(1) NOT NULL DEFAULT 1,
  windows tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (usuario, tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fx_notificacao_vigia (
  nome varchar(40) NOT NULL,
  rodou_em datetime NOT NULL,
  PRIMARY KEY (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
