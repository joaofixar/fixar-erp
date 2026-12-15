-- O banco `global` do Hardness: a fila de transmissão de NF-e (Q001), os erros da Sefaz
-- com o procedimento de ajuda (T136) e as chaves da fila (Q007). O botão Enviar do legado e
-- a tela nova gravam em global.Q001; o serviço nfe (scripts/queueNF) lê e transmite.
-- Nomes em maiúsculas, como o código consulta (o dump antigo em src/hardness3/global.sql
-- vem em minúsculas e sem Q001_Recibo). Só cria o que falta: roda em toda subida.
CREATE DATABASE IF NOT EXISTS `global` DEFAULT CHARACTER SET latin1;

CREATE TABLE IF NOT EXISTS `global`.`Q001` (
  `Q001_Id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `Q001_Database` char(50) DEFAULT NULL,
  `Q001_T007_Id` int(11) DEFAULT NULL,
  `Q001_C004_Id` int(11) DEFAULT NULL,
  `Q001_Flag_Refazer` char(1) NOT NULL DEFAULT 'N',
  `Q001_Flag_Scan` char(1) NOT NULL DEFAULT 'N',
  `Q001_Url` varchar(255) DEFAULT NULL,
  `Q001_Path` varchar(255) DEFAULT NULL,
  `Q001_DataHora` datetime DEFAULT NULL,
  `Q001_C007_Id` int(11) DEFAULT NULL,
  `Q001_Recibo` varchar(60) DEFAULT NULL,
  PRIMARY KEY (`Q001_Id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

ALTER TABLE `global`.`Q001` ADD COLUMN IF NOT EXISTS `Q001_Recibo` varchar(60) DEFAULT NULL;

CREATE TABLE IF NOT EXISTS `global`.`T136` (
  `T136_Id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `T136_Numero_Erro` int(3) DEFAULT NULL,
  `T136_Descricao_Erro` text,
  `T136_Procedimento` text,
  `T136_Flag_Refazer_Chave_Acesso` enum('S','N') DEFAULT 'N',
  PRIMARY KEY (`T136_Id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `global`.`Q007` (
  `Q007_Id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `Q007_Campo` varchar(100) DEFAULT NULL,
  `Q007_Valor` varchar(255) DEFAULT NULL,
  `Q007_Observacao` text,
  PRIMARY KEY (`Q007_Id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
