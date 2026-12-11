-- Contagens da migração. Gerado por regras.py: não edite à mão.
-- Só SELECT: roda com o usuário readonly. Sem WITH: a produção não aceita.
-- Rode fora do horário de movimento, uma query por vez.


-- ============================================================
-- 0. Achar os clientes de marketplace (Mercado Livre, Shopee, TikTok).
--    O marketplace é o MKT no topo do regras.py.
-- ============================================================

-- 0.1 Pelo nome
SELECT D024_Id, D024_Nome_Empresa, D024_Nome_Fantasia, D024_Cnpj
  FROM D024
 WHERE CONCAT_WS(' ', D024_Nome_Empresa, D024_Nome_Fantasia) REGEXP 'mercado ?livre|ebazar|shopee|tik ?tok';

-- 0.2 Os 15 clientes com mais pedidos da empresa 1 nos 3 meses
SELECT T005_D024_Id, D024_Nome_Empresa, D024_Nome_Fantasia, COUNT(*) pedidos
  FROM T005 JOIN D024 ON D024_Id = T005_D024_Id
 WHERE T005_Data_Emissao >= '2026-09-11' AND T005_C004_Id = 1
 GROUP BY T005_D024_Id, D024_Nome_Empresa, D024_Nome_Fantasia
 ORDER BY pedidos DESC
 LIMIT 15;


-- ============================================================
-- 1. Cadastros: quanto sai por estar inativo.
-- ============================================================
SELECT 'D024 clientes/fornecedores' cadastro, COUNT(*) total, SUM(D024_Flag_Ativo = 'N') inativos FROM D024
UNION ALL SELECT 'D001 produtos', COUNT(*), SUM(D001_Flag_Ativo = 'N') FROM D001
UNION ALL SELECT 'D009 produto da empresa 1', COUNT(*), SUM(D009_Flag_Ativo = 'N') FROM D009 WHERE D009_C004_Id = 1
UNION ALL SELECT 'D005 NCM', COUNT(*), SUM(D005_Flag_Ativo = 'N') FROM D005
UNION ALL SELECT 'C007 usuarios', COUNT(*), SUM(C007_Ativo = 'N') FROM C007;


-- ============================================================
-- 2. Movimento: empresa 1, sem marketplace, 3 meses, com o fecho.
--    Marketplace: o cliente do MKT no regras.py.
--    2.1 a 2.4 são os cabeçalhos (vêm inteiros, o recorte é local).
--    2.5 a 2.8 são as tabelas que saem filtradas da produção: é o volume real do dump.
-- ============================================================

-- 2.1 T002 receber
SELECT COUNT(*) FROM (SELECT T002_Id id FROM T002 LEFT JOIN T005 pm ON pm.T005_Id = T002_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T002_Data_Emissao >= '2026-09-11' AND T002_C004_Id = 1 AND IFNULL(T002_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL) x;

-- 2.2 T015 pagar
SELECT COUNT(*) FROM (SELECT T015_Id id FROM T015 WHERE T015_Data_Emissao >= '2026-09-11' AND T015_C004_Id = 1) x;

-- 2.3 T005 pedidos (janela + das notas e títulos)
SELECT COUNT(*) FROM (SELECT T005_Id id FROM T005 WHERE T005_Data_Emissao >= '2026-09-11' AND T005_C004_Id = 1 AND IFNULL(T005_D024_Id, 0) NOT IN (26244) UNION SELECT T007_T005_Id FROM (SELECT T007_Id id FROM T007 LEFT JOIN T005 pm ON pm.T005_Id = T007_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T007_Data_Emissao >= '2026-09-11' AND T007_C004_Id = 1 AND IFNULL(T007_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL UNION SELECT T002_T007_Id FROM (SELECT T002_Id id FROM T002 LEFT JOIN T005 pm ON pm.T005_Id = T002_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T002_Data_Emissao >= '2026-09-11' AND T002_C004_Id = 1 AND IFNULL(T002_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL) a JOIN T002 ON T002_Id = a.id UNION SELECT T015_T007_Id FROM (SELECT T015_Id id FROM T015 WHERE T015_Data_Emissao >= '2026-09-11' AND T015_C004_Id = 1) b JOIN T015 ON T015_Id = b.id) n JOIN T007 ON T007_Id = n.id UNION SELECT T002_T005_Id FROM (SELECT T002_Id id FROM T002 LEFT JOIN T005 pm ON pm.T005_Id = T002_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T002_Data_Emissao >= '2026-09-11' AND T002_C004_Id = 1 AND IFNULL(T002_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL) a JOIN T002 ON T002_Id = a.id) x;

-- 2.4 T003 orçamentos (janela + dos pedidos)
SELECT COUNT(*) FROM (SELECT T003_Id id FROM T003 WHERE T003_Data_Emissao >= '2026-09-11' AND T003_C004_Id = 1 AND IFNULL(T003_D024_Id, 0) NOT IN (26244) UNION SELECT T005_T003_Id FROM (SELECT T005_Id id FROM T005 WHERE T005_Data_Emissao >= '2026-09-11' AND T005_C004_Id = 1 AND IFNULL(T005_D024_Id, 0) NOT IN (26244) UNION SELECT T007_T005_Id FROM (SELECT T007_Id id FROM T007 LEFT JOIN T005 pm ON pm.T005_Id = T007_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T007_Data_Emissao >= '2026-09-11' AND T007_C004_Id = 1 AND IFNULL(T007_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL UNION SELECT T002_T007_Id FROM (SELECT T002_Id id FROM T002 LEFT JOIN T005 pm ON pm.T005_Id = T002_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T002_Data_Emissao >= '2026-09-11' AND T002_C004_Id = 1 AND IFNULL(T002_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL) a JOIN T002 ON T002_Id = a.id UNION SELECT T015_T007_Id FROM (SELECT T015_Id id FROM T015 WHERE T015_Data_Emissao >= '2026-09-11' AND T015_C004_Id = 1) b JOIN T015 ON T015_Id = b.id) n JOIN T007 ON T007_Id = n.id UNION SELECT T002_T005_Id FROM (SELECT T002_Id id FROM T002 LEFT JOIN T005 pm ON pm.T005_Id = T002_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T002_Data_Emissao >= '2026-09-11' AND T002_C004_Id = 1 AND IFNULL(T002_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL) a JOIN T002 ON T002_Id = a.id) p JOIN T005 ON T005_Id = p.id) x;

-- 2.5 T007 (filtro do dump)
SELECT COUNT(*) FROM T007 WHERE T007_Id IN (SELECT id FROM (SELECT T007_Id id FROM T007 LEFT JOIN T005 pm ON pm.T005_Id = T007_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T007_Data_Emissao >= '2026-09-11' AND T007_C004_Id = 1 AND IFNULL(T007_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL UNION SELECT T002_T007_Id FROM (SELECT T002_Id id FROM T002 LEFT JOIN T005 pm ON pm.T005_Id = T002_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T002_Data_Emissao >= '2026-09-11' AND T002_C004_Id = 1 AND IFNULL(T002_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL) a JOIN T002 ON T002_Id = a.id UNION SELECT T015_T007_Id FROM (SELECT T015_Id id FROM T015 WHERE T015_Data_Emissao >= '2026-09-11' AND T015_C004_Id = 1) b JOIN T015 ON T015_Id = b.id) z);

-- 2.6 T008 (filtro do dump)
SELECT COUNT(*) FROM T008 WHERE T008_T007_Id IN (SELECT id FROM (SELECT T007_Id id FROM T007 LEFT JOIN T005 pm ON pm.T005_Id = T007_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T007_Data_Emissao >= '2026-09-11' AND T007_C004_Id = 1 AND IFNULL(T007_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL UNION SELECT T002_T007_Id FROM (SELECT T002_Id id FROM T002 LEFT JOIN T005 pm ON pm.T005_Id = T002_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T002_Data_Emissao >= '2026-09-11' AND T002_C004_Id = 1 AND IFNULL(T002_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL) a JOIN T002 ON T002_Id = a.id UNION SELECT T015_T007_Id FROM (SELECT T015_Id id FROM T015 WHERE T015_Data_Emissao >= '2026-09-11' AND T015_C004_Id = 1) b JOIN T015 ON T015_Id = b.id) z);

-- 2.7 T006 (filtro do dump)
SELECT COUNT(*) FROM T006 WHERE T006_T005_Id IN (SELECT id FROM (SELECT T005_Id id FROM T005 WHERE T005_Data_Emissao >= '2026-09-11' AND T005_C004_Id = 1 AND IFNULL(T005_D024_Id, 0) NOT IN (26244) UNION SELECT T007_T005_Id FROM (SELECT T007_Id id FROM T007 LEFT JOIN T005 pm ON pm.T005_Id = T007_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T007_Data_Emissao >= '2026-09-11' AND T007_C004_Id = 1 AND IFNULL(T007_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL UNION SELECT T002_T007_Id FROM (SELECT T002_Id id FROM T002 LEFT JOIN T005 pm ON pm.T005_Id = T002_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T002_Data_Emissao >= '2026-09-11' AND T002_C004_Id = 1 AND IFNULL(T002_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL) a JOIN T002 ON T002_Id = a.id UNION SELECT T015_T007_Id FROM (SELECT T015_Id id FROM T015 WHERE T015_Data_Emissao >= '2026-09-11' AND T015_C004_Id = 1) b JOIN T015 ON T015_Id = b.id) n JOIN T007 ON T007_Id = n.id UNION SELECT T002_T005_Id FROM (SELECT T002_Id id FROM T002 LEFT JOIN T005 pm ON pm.T005_Id = T002_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T002_Data_Emissao >= '2026-09-11' AND T002_C004_Id = 1 AND IFNULL(T002_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL) a JOIN T002 ON T002_Id = a.id) z);

-- 2.8 T004 (filtro do dump)
SELECT COUNT(*) FROM T004 WHERE T004_T003_Id IN (SELECT id FROM (SELECT T003_Id id FROM T003 WHERE T003_Data_Emissao >= '2026-09-11' AND T003_C004_Id = 1 AND IFNULL(T003_D024_Id, 0) NOT IN (26244) UNION SELECT T005_T003_Id FROM (SELECT T005_Id id FROM T005 WHERE T005_Data_Emissao >= '2026-09-11' AND T005_C004_Id = 1 AND IFNULL(T005_D024_Id, 0) NOT IN (26244) UNION SELECT T007_T005_Id FROM (SELECT T007_Id id FROM T007 LEFT JOIN T005 pm ON pm.T005_Id = T007_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T007_Data_Emissao >= '2026-09-11' AND T007_C004_Id = 1 AND IFNULL(T007_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL UNION SELECT T002_T007_Id FROM (SELECT T002_Id id FROM T002 LEFT JOIN T005 pm ON pm.T005_Id = T002_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T002_Data_Emissao >= '2026-09-11' AND T002_C004_Id = 1 AND IFNULL(T002_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL) a JOIN T002 ON T002_Id = a.id UNION SELECT T015_T007_Id FROM (SELECT T015_Id id FROM T015 WHERE T015_Data_Emissao >= '2026-09-11' AND T015_C004_Id = 1) b JOIN T015 ON T015_Id = b.id) n JOIN T007 ON T007_Id = n.id UNION SELECT T002_T005_Id FROM (SELECT T002_Id id FROM T002 LEFT JOIN T005 pm ON pm.T005_Id = T002_T005_Id AND pm.T005_D024_Id IN (26244) WHERE T002_Data_Emissao >= '2026-09-11' AND T002_C004_Id = 1 AND IFNULL(T002_D024_Id, 0) NOT IN (26244) AND pm.T005_Id IS NULL) a JOIN T002 ON T002_Id = a.id) p JOIN T005 ON T005_Id = p.id) z);


-- ============================================================
-- 3. Tamanho do que sai da produção filtrado (MB por linha × linhas do bloco 2).
-- ============================================================
SELECT table_name, table_rows, ROUND((data_length + index_length) / 1024 / 1024) mb,
       ROUND((data_length + index_length) / GREATEST(table_rows, 1) / 1024) kb_por_linha
  FROM information_schema.tables
 WHERE table_schema = DATABASE() AND table_name IN ('t004', 't006', 't007', 't008');
