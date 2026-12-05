-- Condições de pagamento do sistema novo (docs/adr/0021). Não é tabela do Hardness
-- e não vem da produção: a subida cria aqui, na Base local, e não escreve na produção.
-- A faixa guarda o texto que a tela edita; as condições são esse texto partido
-- (alternativas separadas por " - ", prazos de uma condição por "/").
-- A carga só entra com o cadastro vazio, para não cobrir o que alguém já alterou.

CREATE TABLE IF NOT EXISTS fx_faixa_pagamento (
  id int unsigned NOT NULL AUTO_INCREMENT,
  valor_minimo decimal(14,2) NOT NULL,
  valor_maximo decimal(14,2) NOT NULL,
  parcelas varchar(500) NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fx_condicao_pagamento (
  id int unsigned NOT NULL AUTO_INCREMENT,
  faixa_id int unsigned NOT NULL,
  ordem smallint unsigned NOT NULL,
  prazos varchar(80) NOT NULL,
  PRIMARY KEY (id),
  KEY faixa_id (faixa_id)
) ENGINE=InnoDB;

INSERT INTO fx_faixa_pagamento (id, valor_minimo, valor_maximo, parcelas)
SELECT id, valor_minimo, valor_maximo, parcelas FROM (
  SELECT 1 AS id, 300.00 AS valor_minimo, 500.00 AS valor_maximo, '15 - 21' AS parcelas
  UNION ALL SELECT 2, 501.00, 800.00, '21 - 28'
  UNION ALL SELECT 3, 801.00, 1200.00, '28 - 21/35 - 28/35 - 35'
  UNION ALL SELECT 4, 1201.00, 2000.00, '28 - 35 - 28/42 - 28/35/42'
  UNION ALL SELECT 5, 2001.00, 4500.00, '28 - 35 - 28/42 - 28/56 - 28/35/42 - 28/42/56 - 42 - 28/35/42/49'
  UNION ALL SELECT 6, 4501.00, 8000.00, '28 - 35 - 28/42 - 28/56 - 28/35/42 - 28/42/56 - 28/35/42/49/56 - 42 - 45 - 30/60 - 28/42/56/70 - 30/45/60'
  UNION ALL SELECT 7, 8001.00, 12000.00, '28 - 35 - 28/42 - 28/56 - 28/35/42 - 28/42/56 - 28/35/42/49/56 - 28/42/56 - 28/42/56/70 - 42 - 30/60 - 30/45/60'
  UNION ALL SELECT 8, 12001.00, 100000.00, '30 - 42 - 30/45/60 - 30/60 - 30/60/90 - 30/45/60/75/90'
) AS carga
WHERE (SELECT COUNT(*) FROM fx_faixa_pagamento) = 0;

INSERT INTO fx_condicao_pagamento (faixa_id, ordem, prazos)
SELECT faixa_id, ordem, prazos FROM (
  SELECT 1 AS faixa_id, 1 AS ordem, '15' AS prazos
  UNION ALL SELECT 1, 2, '21'
  UNION ALL SELECT 2, 1, '21'
  UNION ALL SELECT 2, 2, '28'
  UNION ALL SELECT 3, 1, '28'
  UNION ALL SELECT 3, 2, '21/35'
  UNION ALL SELECT 3, 3, '28/35'
  UNION ALL SELECT 3, 4, '35'
  UNION ALL SELECT 4, 1, '28'
  UNION ALL SELECT 4, 2, '35'
  UNION ALL SELECT 4, 3, '28/42'
  UNION ALL SELECT 4, 4, '28/35/42'
  UNION ALL SELECT 5, 1, '28'
  UNION ALL SELECT 5, 2, '35'
  UNION ALL SELECT 5, 3, '28/42'
  UNION ALL SELECT 5, 4, '28/56'
  UNION ALL SELECT 5, 5, '28/35/42'
  UNION ALL SELECT 5, 6, '28/42/56'
  UNION ALL SELECT 5, 7, '42'
  UNION ALL SELECT 5, 8, '28/35/42/49'
  UNION ALL SELECT 6, 1, '28'
  UNION ALL SELECT 6, 2, '35'
  UNION ALL SELECT 6, 3, '28/42'
  UNION ALL SELECT 6, 4, '28/56'
  UNION ALL SELECT 6, 5, '28/35/42'
  UNION ALL SELECT 6, 6, '28/42/56'
  UNION ALL SELECT 6, 7, '28/35/42/49/56'
  UNION ALL SELECT 6, 8, '42'
  UNION ALL SELECT 6, 9, '45'
  UNION ALL SELECT 6, 10, '30/60'
  UNION ALL SELECT 6, 11, '28/42/56/70'
  UNION ALL SELECT 6, 12, '30/45/60'
  UNION ALL SELECT 7, 1, '28'
  UNION ALL SELECT 7, 2, '35'
  UNION ALL SELECT 7, 3, '28/42'
  UNION ALL SELECT 7, 4, '28/56'
  UNION ALL SELECT 7, 5, '28/35/42'
  UNION ALL SELECT 7, 6, '28/42/56'
  UNION ALL SELECT 7, 7, '28/35/42/49/56'
  UNION ALL SELECT 7, 8, '28/42/56'
  UNION ALL SELECT 7, 9, '28/42/56/70'
  UNION ALL SELECT 7, 10, '42'
  UNION ALL SELECT 7, 11, '30/60'
  UNION ALL SELECT 7, 12, '30/45/60'
  UNION ALL SELECT 8, 1, '30'
  UNION ALL SELECT 8, 2, '42'
  UNION ALL SELECT 8, 3, '30/45/60'
  UNION ALL SELECT 8, 4, '30/60'
  UNION ALL SELECT 8, 5, '30/60/90'
  UNION ALL SELECT 8, 6, '30/45/60/75/90'
) AS carga
WHERE (SELECT COUNT(*) FROM fx_condicao_pagamento) = 0
  AND (SELECT COUNT(*) FROM fx_faixa_pagamento) = 8
  AND (SELECT parcelas FROM fx_faixa_pagamento WHERE id = 1) = '15 - 21';
