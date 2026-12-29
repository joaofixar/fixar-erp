-- Os itens de orçamento e de pedido juntados num item só da Quotation (docs/adr/0074). Não é tabela do Hardness: a T294
-- guarda um item de origem (T294_T004_Id ou T294_T006_Id), e aqui ficam os outros. tabela: T004 ou T006.

CREATE TABLE IF NOT EXISTS fx_quotation_junta (
  item int unsigned NOT NULL,
  tabela char(4) NOT NULL,
  origem int unsigned NOT NULL,
  PRIMARY KEY (item, tabela, origem)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
