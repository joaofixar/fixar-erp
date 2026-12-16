-- Histórico dos e-mails do sistema novo (docs/adr/0062). Não é tabela do Hardness. Cada envio,
-- aceito ou recusado, com o documento (modelo + id), quem mandou, para quem e o motivo da recusa.
-- O Fx\Dominio\Email\Estrutura tem o mesmo texto e cria a tabela se o banco ainda não a tiver.

CREATE TABLE IF NOT EXISTS fx_email_envio (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  empresa int unsigned NOT NULL,
  usuario int unsigned NOT NULL,
  modelo varchar(20) NOT NULL,
  documento_id int unsigned NOT NULL,
  documento varchar(20) NOT NULL DEFAULT '',
  remetente varchar(120) NOT NULL DEFAULT '',
  para varchar(1000) NOT NULL DEFAULT '',
  cc varchar(1000) NOT NULL DEFAULT '',
  cco varchar(1000) NOT NULL DEFAULT '',
  assunto varchar(255) NOT NULL DEFAULT '',
  texto text NOT NULL,
  anexos varchar(1000) NOT NULL DEFAULT '',
  enviado tinyint(1) NOT NULL DEFAULT 0,
  erro varchar(500) NOT NULL DEFAULT '',
  criado_em datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  KEY documento (modelo, documento_id, id),
  KEY empresa (empresa, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
