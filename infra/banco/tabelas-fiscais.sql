-- O modelo fiscal novo (fase 1 do motor, docs/adr/0068). Não é tabela do Hardness. O que vem de
-- fonte oficial (NCM, TIPI, CEST, interestaduais) e a matriz de ICMS por UF, com vigência (fim NULL =
-- vigente). Quem enche é backend/ferramentas/tabelas-fiscais.php. O mesmo texto está em
-- Fx\Dominio\Fiscal\Oficial\Estrutura.

CREATE TABLE IF NOT EXISTS fx_fis_importacao (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  fonte varchar(20) NOT NULL,
  versao varchar(200) NOT NULL DEFAULT '',
  sha char(64) NOT NULL DEFAULT '',
  vigencia date NOT NULL,
  linhas int unsigned NOT NULL DEFAULT 0,
  novas int unsigned NOT NULL DEFAULT 0,
  mudadas int unsigned NOT NULL DEFAULT 0,
  encerradas int unsigned NOT NULL DEFAULT 0,
  aplicada_em datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  KEY fonte (fonte, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fx_fis_ncm (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  codigo varchar(8) NOT NULL,
  descricao varchar(1000) NOT NULL DEFAULT '',
  ato varchar(120) NOT NULL DEFAULT '',
  inicio date NOT NULL,
  fim date DEFAULT NULL,
  importacao bigint unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY vigente (codigo, fim)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fx_fis_tipi (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  ncm varchar(8) NOT NULL,
  ex varchar(3) NOT NULL DEFAULT '',
  aliquota varchar(8) NOT NULL DEFAULT '',
  inicio date NOT NULL,
  fim date DEFAULT NULL,
  importacao bigint unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY vigente (ncm, ex, fim)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fx_fis_cest (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  cest varchar(7) NOT NULL,
  ncm varchar(8) NOT NULL,
  segmento varchar(200) NOT NULL DEFAULT '',
  descricao varchar(1000) NOT NULL DEFAULT '',
  inicio date NOT NULL,
  fim date DEFAULT NULL,
  importacao bigint unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY vigente (cest, ncm, fim),
  KEY ncm (ncm, fim)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fx_fis_icms_uf (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  empresa int unsigned NOT NULL DEFAULT 0,
  uf_origem char(2) NOT NULL,
  uf_destino char(2) NOT NULL,
  aliquota varchar(8) NOT NULL DEFAULT '',
  aliquota_importado varchar(8) NOT NULL DEFAULT '',
  fcp varchar(8) NOT NULL DEFAULT '',
  fonte varchar(20) NOT NULL DEFAULT '',
  inicio date NOT NULL,
  fim date DEFAULT NULL,
  importacao bigint unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY vigente (empresa, uf_origem, uf_destino, fim)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

