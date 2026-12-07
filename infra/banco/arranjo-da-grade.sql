-- Arranjo da grade (docs/adr/0023). Não é tabela do Hardness e não vem da
-- produção: a subida cria aqui, na Base local. Uma linha por usuário e por
-- lista. A empresa não entra na chave. A ordem das colunas inclui as escondidas,
-- para mostrar de novo devolver a coluna ao lugar dela.

CREATE TABLE IF NOT EXISTS fx_arranjo_grade (
  usuario_id int unsigned NOT NULL,
  lista varchar(191) NOT NULL,
  ordem varchar(255) NOT NULL DEFAULT '',
  colunas text NOT NULL,
  escondidas text NOT NULL,
  PRIMARY KEY (usuario_id, lista)
) ENGINE=InnoDB;
