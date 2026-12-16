-- Fotos do produto (docs/adr/0058). Não é tabela do Hardness: o arquivo fica privado no bucket do
-- ERP no Cloudflare R2 (Arquivo\R2), e aqui só a lista, para a ficha mostrar e remover. A chave é
-- o caminho no bucket (produtos/{D001_Id}/fotos/{nome}.webp). As fotos antigas do Hardness (T172,
-- no disco) continuam onde estão e a ficha as mostra depois destas.

CREATE TABLE IF NOT EXISTS fx_produto_foto (
  id int unsigned NOT NULL AUTO_INCREMENT,
  produto_id int unsigned NOT NULL,
  chave varchar(191) NOT NULL,
  nome varchar(150) NOT NULL DEFAULT '',
  ordem int unsigned NOT NULL DEFAULT 0,
  criado_em datetime NOT NULL DEFAULT current_timestamp(),
  criado_por int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY chave (chave),
  KEY produto (produto_id, ordem)
) ENGINE=InnoDB;
