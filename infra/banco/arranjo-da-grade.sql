-- Arranjo da grade (docs/adr/0023, docs/adr/0024). Não é tabela do Hardness e
-- não vem da produção: a subida cria aqui, na Base local. Uma linha por usuário
-- e por lista. A empresa não entra na chave. A ordem das colunas inclui as
-- escondidas, para mostrar de novo devolver a coluna ao lugar dela. larguras é
-- o mapa da coluna que a pessoa ajustou para um inteiro positivo, em pixels.
-- congelada é o id de uma coluna, ou vazio. Não muda a ordem das colunas.

CREATE TABLE IF NOT EXISTS fx_arranjo_grade (
  usuario_id int unsigned NOT NULL,
  lista varchar(191) NOT NULL,
  ordem varchar(255) NOT NULL DEFAULT '',
  colunas text NOT NULL,
  escondidas text NOT NULL,
  larguras text NOT NULL,
  congelada varchar(191) NOT NULL DEFAULT '',
  PRIMARY KEY (usuario_id, lista)
) ENGINE=InnoDB;

-- Base que já tem a tabela: a largura e a coluna congelada entram na subida, na Base local.
ALTER TABLE fx_arranjo_grade
  ADD COLUMN IF NOT EXISTS larguras text NOT NULL DEFAULT ('{}');

ALTER TABLE fx_arranjo_grade
  ADD COLUMN IF NOT EXISTS congelada varchar(191) NOT NULL DEFAULT '';
