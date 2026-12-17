"""Regras da migração da produção legada para o banco do sistema novo (Coolify).

Gera, a partir das mesmas regras:
- conjuntos.tsv: as consultas dos pais que entram (notas, pedidos, orçamentos), que o baixar.sh
  roda uma vez na produção.
- filtros-producao.tsv: tabela<TAB>conjunto<TAB>pais por lote<TAB>WHERE das tabelas grandes
  (notas e itens), baixadas por lote de pais.
- tabelas-inteiras.txt: as tabelas pequenas, que vêm inteiras da produção.
- recorte.sql: roda no banco de preparo (migracao), depois da carga, e apaga o que fica de fora.
- contagens.sql: as mesmas condições em COUNT, para conferir o volume no Beekeeper.

Regras (decididas em 2026-12-11):
- Movimento (orçamento, pedido, nota, títulos): só os 3 meses, só a empresa 1, sem o cliente
  de marketplace. Nota e título de pedido de marketplace também ficam fora.
- Cadastros: todos, menos os inativos. O inativo fica se o movimento dos 3 meses apontar para ele.
- Produto: a decisão é por D001 (ativo e com código); as marcas (D049) e o produto da
  empresa 1 (D009) vão junto com ele.
- Tabelas de apoio pequenas: inteiras, com a flag de ativo como está.

Uso: python3 regras.py   (depois de mudar CORTE, EMP ou MKT; na virada, CORTE = hoje - 3 meses)
"""
import os

os.chdir(os.path.dirname(os.path.abspath(__file__)))

CORTE = "'2026-09-11'"
EMP = "1"
MKT = "(26244)"         # D024_Id do cliente FATURAMENTO MKT (decidido em 2026-12-11)

# ---------- Movimento: raízes (janela + empresa 1 + fora do marketplace) ----------
R_T002 = (f"SELECT T002_Id id FROM T002 LEFT JOIN T005 pm ON pm.T005_Id = T002_T005_Id AND pm.T005_D024_Id IN {MKT} "
          f"WHERE T002_Data_Emissao >= {CORTE} AND T002_C004_Id = {EMP} AND IFNULL(T002_D024_Id, 0) NOT IN {MKT} AND pm.T005_Id IS NULL")
R_T015 = f"SELECT T015_Id id FROM T015 WHERE T015_Data_Emissao >= {CORTE} AND T015_C004_Id = {EMP}"
R_T007 = (f"SELECT T007_Id id FROM T007 LEFT JOIN T005 pm ON pm.T005_Id = T007_T005_Id AND pm.T005_D024_Id IN {MKT} "
          f"WHERE T007_Data_Emissao >= {CORTE} AND T007_C004_Id = {EMP} AND IFNULL(T007_D024_Id, 0) NOT IN {MKT} AND pm.T005_Id IS NULL")
R_T005 = f"SELECT T005_Id id FROM T005 WHERE T005_Data_Emissao >= {CORTE} AND T005_C004_Id = {EMP} AND IFNULL(T005_D024_Id, 0) NOT IN {MKT}"
R_T003 = f"SELECT T003_Id id FROM T003 WHERE T003_Data_Emissao >= {CORTE} AND T003_C004_Id = {EMP} AND IFNULL(T003_D024_Id, 0) NOT IN {MKT}"

# Fecho: título -> nota -> pedido -> orçamento.
NOTA = (f"{R_T007} UNION SELECT T002_T007_Id FROM ({R_T002}) a JOIN T002 ON T002_Id = a.id "
        f"UNION SELECT T015_T007_Id FROM ({R_T015}) b JOIN T015 ON T015_Id = b.id")
PED = (f"{R_T005} UNION SELECT T007_T005_Id FROM ({NOTA}) n JOIN T007 ON T007_Id = n.id "
       f"UNION SELECT T002_T005_Id FROM ({R_T002}) a JOIN T002 ON T002_Id = a.id")
ORC = f"{R_T003} UNION SELECT T005_T003_Id FROM ({PED}) p JOIN T005 ON T005_Id = p.id"


def em(col, conj):
    # IN sobre tabela derivada: o MySQL antigo da produção materializa em vez de reexecutar por linha.
    return f"{col} IN (SELECT id FROM ({conj}) z)"


# ---------- 1. Filtros da produção (só o que é grande demais para vir inteiro) ----------
producao = {
    "T007": em("T007_Id", NOTA),
    "T007A": em("T007A_T007_Id", NOTA),
    "T008": em("T008_T007_Id", NOTA),
    "T008A": f"T008A_T008_Id IN (SELECT T008_Id FROM ({NOTA}) n JOIN T008 ON T008_T007_Id = n.id)",
    "T006": em("T006_T005_Id", PED),
    "T006A": f"T006A_T006_Id IN (SELECT T006_Id FROM ({PED}) p JOIN T006 ON T006_T005_Id = p.id)",
    "T004": em("T004_T003_Id", ORC),
    "T004A": f"T004A_T004_Id IN (SELECT T004_Id FROM ({ORC}) o JOIN T004 ON T004_T003_Id = o.id)",
}
# Para o baixar.sh: os conjuntos de pais saem uma vez da produção (a consulta pesada) e os
# itens saem por lote de pais, pelo índice. {ids} é trocado pela lista de ids do lote.
# Estoque (T001 é o histórico de lançamentos): o lançamento a que a D009 da empresa aponta
# (último movimento e preços da loja). O resto do histórico fica; T001_Data_Lancamento não tem índice.
ESTOQUE = (f"SELECT D009_T001_Id id FROM D009 WHERE D009_C004_Id = {EMP} AND D009_T001_Id > 0 "
           f"UNION SELECT D009_Preco_Loja_T001_Id FROM D009 WHERE D009_C004_Id = {EMP} AND D009_Preco_Loja_T001_Id > 0 "
           f"UNION SELECT D009_Preco_Loja_Real_T001_Id FROM D009 WHERE D009_C004_Id = {EMP} AND D009_Preco_Loja_Real_T001_Id > 0")
# Compras (o S.R.M.): os mesmos 3 meses da empresa 1, sem recorte local (o filtro é na produção),
# para poderem vir sozinhas com o carregar.sh de tabelas. Fecho: nota recebida -> conhecimento e
# ordem de compra (pelo item da nota, T014, que já vem inteira) -> cotação da ordem.
R_T013 = f"SELECT T013_Id id FROM T013 WHERE T013_Data_Entrada >= {CORTE} AND T013_C004_Id = {EMP}"
NOTA_ENTRADA = R_T013
CONHECIMENTO = (f"SELECT T084_Id id FROM T084 WHERE T084_Data_Emissao >= {CORTE} AND T084_C004_Id = {EMP} "
                f"UNION SELECT T013_T084_Id FROM ({R_T013}) e JOIN T013 ON T013_Id = e.id")
ORDEM = (f"SELECT T224_Id id FROM T224 WHERE T224_Data_Emissao >= {CORTE} AND T224_C004_Id = {EMP} "
         f"UNION SELECT T225_T224_Id FROM ({R_T013}) e JOIN T014 ON T014_T013_Id = e.id JOIN T225 ON T225_Id = T014_T225_Id")
COTACAO = (f"SELECT T218_Id id FROM T218 WHERE T218_Data_Emissao >= {CORTE} AND T218_C004_Id = {EMP} "
           f"UNION SELECT T224_T218_Id FROM ({ORDEM}) o JOIN T224 ON T224_Id = o.id")
# Cobrança: os boletos dos títulos que entram, e as remessas e os retornos dos 3 meses da
# empresa (o retorno já importado pelo Hardness é recusado pelo sistema novo pelo cabeçalho).
BOLETO = f"SELECT T117_Id id FROM T117 WHERE T117_T002_Id IN ({R_T002})"
REMESSA = f"SELECT T035_Id id FROM T035 WHERE T035_Data_Processamento >= {CORTE} AND T035_C004_Id = {EMP}"
RETORNO = f"SELECT T037_Id id FROM T037 WHERE T037_Data_Processamento >= {CORTE} AND T037_C004_Id = {EMP}"

CONJUNTOS = {"nota": NOTA, "pedido": PED, "orcamento": ORC, "estoque": ESTOQUE,
             "notaentrada": NOTA_ENTRADA, "conhecimento": CONHECIMENTO, "ordem": ORDEM, "cotacao": COTACAO,
             "boleto": BOLETO, "remessa": REMESSA, "retorno": RETORNO}
LOTES = [  # tabela, conjunto, molde do WHERE, pais por lote
    ("t007", "nota", "T007_Id IN ({ids})", 500),
    ("t007a", "nota", "T007A_T007_Id IN ({ids})", 500),
    ("t008", "nota", "T008_T007_Id IN ({ids})", 200),
    ("t008a", "nota", "T008A_T008_Id IN (SELECT T008_Id FROM T008 WHERE T008_T007_Id IN ({ids}))", 200),
    ("t006", "pedido", "T006_T005_Id IN ({ids})", 50),
    ("t006a", "pedido", "T006A_T006_Id IN (SELECT T006_Id FROM T006 WHERE T006_T005_Id IN ({ids}))", 200),
    ("t004", "orcamento", "T004_T003_Id IN ({ids})", 100),
    ("t001", "estoque", "T001_Id IN ({ids})", 2000),
    ("t004a", "orcamento", "T004A_T004_Id IN (SELECT T004_Id FROM T004 WHERE T004_T003_Id IN ({ids}))", 200),
    # compras (S.R.M.): nota recebida, conhecimento, ordem de compra e cotação, com as filhas
    ("t013", "notaentrada", "T013_Id IN ({ids})", 500),
    ("t013a", "notaentrada", "T013A_T013_Id IN ({ids})", 500),
    ("t085", "notaentrada", "T085_T013_Id IN ({ids})", 500),
    ("t084", "conhecimento", "T084_Id IN ({ids})", 500),
    ("t084a", "conhecimento", "T084A_T084_Id IN ({ids})", 500),
    ("t224", "ordem", "T224_Id IN ({ids})", 500),
    ("t224a", "ordem", "T224A_T224_Id IN ({ids})", 500),
    ("t225", "ordem", "T225_T224_Id IN ({ids})", 100),
    ("t225a", "ordem", "T225A_T225_Id IN (SELECT T225_Id FROM T225 WHERE T225_T224_Id IN ({ids}))", 100),
    ("t204", "ordem", "T204_T225_Id IN (SELECT T225_Id FROM T225 WHERE T225_T224_Id IN ({ids}))", 100),
    ("t226", "ordem", "T226_T224_Id IN ({ids})", 500),
    ("t228", "ordem", "T228_T224_Id IN ({ids})", 500),
    ("t230", "ordem", "T230_T224_Id IN ({ids})", 500),
    ("t231", "ordem", "T231_T224_Id IN ({ids})", 500),
    ("t218", "cotacao", "T218_Id IN ({ids})", 500),
    ("t218a", "cotacao", "T218A_T218_Id IN ({ids})", 500),
    ("t219", "cotacao", "T219_T218_Id IN ({ids})", 100),
    ("t219a", "cotacao", "T219A_T219_Id IN (SELECT T219_Id FROM T219 WHERE T219_T218_Id IN ({ids}))", 100),
    ("t202", "cotacao", "T202_T219_Id IN (SELECT T219_Id FROM T219 WHERE T219_T218_Id IN ({ids}))", 100),
    ("t220", "cotacao", "T220_T218_Id IN ({ids})", 500),
    ("t221", "cotacao", "T221_T218_Id IN ({ids})", 500),
    ("t222", "cotacao", "T222_T218_Id IN ({ids})", 500),
    ("t223", "cotacao", "T223_T218_Id IN ({ids})", 500),
    ("t139", "cotacao", "T139_T218_Id IN ({ids})", 500),
    # cobrança (boleto, remessa e retorno CNAB)
    ("t117", "boleto", "T117_Id IN ({ids})", 500),
    ("t117a", "boleto", "T117A_T117_Id IN ({ids})", 500),
    ("t035", "remessa", "T035_Id IN ({ids})", 50),
    ("t037", "retorno", "T037_Id IN ({ids})", 50),
    ("t038", "retorno", "T038_T037_Id IN ({ids})", 50),
]
with open("conjuntos.tsv", "w", encoding="utf-8", newline="\n") as f:
    for nome, sql in CONJUNTOS.items():
        f.write(f"{nome}\tSELECT DISTINCT id FROM ({sql}) z WHERE id > 0 ORDER BY id\n")
with open("filtros-producao.tsv", "w", encoding="utf-8", newline="\n") as f:
    for t, conj, molde, n in LOTES:
        f.write(f"{t}\t{conj}\t{n}\t{molde}\n")

INTEIRAS = [
    # cabeçalhos do movimento e títulos (o recorte é local)
    "t003", "t003a", "t005", "t005a", "t002", "t002a", "t015", "t015a",
    # cadastros e fiscal
    "d024", "d024a", "d001", "d001a", "d049", "d049a", "d009", "d009a", "d005", "d006", "d006a", "d053", "c007",
    # regras fiscais que o item e a nota consultam (faltaram na carga de 2026-12-11):
    # regra de CFOP, NCM por empresa (ST/IPI), IBPT, pauta da marca, conversão de unidade, bancos
    "d137", "d149", "d165", "d041", "d184", "d062",
    # apoio
    "c008", "d002", "d003", "d004", "d007", "d013", "d014", "d015", "d021", "d022", "d022a", "d027", "d031", "d032",
    "d036", "d037", "d040", "d044", "d047", "d058", "d060", "d073", "d082", "d116", "d146", "d148", "d188",
    "t014", "t075",
    # apoio das compras (S.R.M.): fornecedor do produto e tabelas pequenas das telas de compra
    "t208", "t209", "t212", "t232", "t238", "t240", "t241",
]
with open("tabelas-inteiras.txt", "w", encoding="utf-8", newline="\n") as f:
    f.write("\n".join(INTEIRAS) + "\n")

# ---------- 2. Contagens (Beekeeper) ----------
C = []
C.append(f"""-- Contagens da migração. Gerado por regras.py: não edite à mão.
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
 WHERE T005_Data_Emissao >= {CORTE} AND T005_C004_Id = {EMP}
 GROUP BY T005_D024_Id, D024_Nome_Empresa, D024_Nome_Fantasia
 ORDER BY pedidos DESC
 LIMIT 15;


-- ============================================================
-- 1. Cadastros: quanto sai por estar inativo.
-- ============================================================
SELECT 'D024 clientes/fornecedores' cadastro, COUNT(*) total, SUM(D024_Flag_Ativo = 'N') inativos FROM D024
UNION ALL SELECT 'D001 produtos', COUNT(*), SUM(D001_Flag_Ativo = 'N') FROM D001
UNION ALL SELECT 'D009 produto da empresa 1', COUNT(*), SUM(D009_Flag_Ativo = 'N') FROM D009 WHERE D009_C004_Id = {EMP}
UNION ALL SELECT 'D005 NCM', COUNT(*), SUM(D005_Flag_Ativo = 'N') FROM D005
UNION ALL SELECT 'C007 usuarios', COUNT(*), SUM(C007_Ativo = 'N') FROM C007;


-- ============================================================
-- 2. Movimento: empresa 1, sem marketplace, 3 meses, com o fecho.
--    Marketplace: o cliente do MKT no regras.py.
--    2.1 a 2.4 são os cabeçalhos (vêm inteiros, o recorte é local).
--    2.5 a 2.8 são as tabelas que saem filtradas da produção: é o volume real do dump.
-- ============================================================
""")
conts = [
    ("T002 receber", f"SELECT COUNT(*) FROM ({R_T002}) x"),
    ("T015 pagar", f"SELECT COUNT(*) FROM ({R_T015}) x"),
    ("T005 pedidos (janela + das notas e títulos)", f"SELECT COUNT(*) FROM ({PED}) x"),
    ("T003 orçamentos (janela + dos pedidos)", f"SELECT COUNT(*) FROM ({ORC}) x"),
]
conts += [(f"{t} (filtro do dump)", f"SELECT COUNT(*) FROM {t} WHERE {w}") for t, w in producao.items() if not t.endswith("A")]
for i, (nome, sql) in enumerate(conts, 1):
    C += [f"-- 2.{i} {nome}", sql + ";", ""]
C.append("""
-- ============================================================
-- 3. Tamanho do que sai da produção filtrado (MB por linha × linhas do bloco 2).
-- ============================================================
SELECT table_name, table_rows, ROUND((data_length + index_length) / 1024 / 1024) mb,
       ROUND((data_length + index_length) / GREATEST(table_rows, 1) / 1024) kb_por_linha
  FROM information_schema.tables
 WHERE table_schema = DATABASE() AND table_name IN ('t004', 't006', 't007', 't008');
""")
open("contagens.sql", "w", encoding="utf-8", newline="\n").write("\n".join(C))

# ---------- 3. Recorte local (base de preparo: MariaDB novo, pode escrever) ----------
L = [f"""-- Recorte da migração no banco de preparo (migracao). Gerado por regras.py: não edite à mão.
-- O carregar.sh roda este arquivo no banco migracao, depois da carga. NUNCA na produção legada.
SET SESSION sql_mode = '';

-- 1. Movimento que fica
CREATE OR REPLACE TABLE mig_t002 (id INT UNSIGNED PRIMARY KEY) IGNORE AS {R_T002};
CREATE OR REPLACE TABLE mig_t015 (id INT UNSIGNED PRIMARY KEY) IGNORE AS {R_T015};
CREATE OR REPLACE TABLE mig_t007 (id INT UNSIGNED PRIMARY KEY) IGNORE AS
  {R_T007}
  UNION SELECT T002_T007_Id FROM mig_t002 JOIN T002 ON T002_Id = id WHERE T002_T007_Id > 0
  UNION SELECT T015_T007_Id FROM mig_t015 JOIN T015 ON T015_Id = id WHERE T015_T007_Id > 0;
CREATE OR REPLACE TABLE mig_t005 (id INT UNSIGNED PRIMARY KEY) IGNORE AS
  {R_T005}
  UNION SELECT T007_T005_Id FROM mig_t007 JOIN T007 ON T007_Id = id WHERE T007_T005_Id > 0
  UNION SELECT T002_T005_Id FROM mig_t002 JOIN T002 ON T002_Id = id WHERE T002_T005_Id > 0;
CREATE OR REPLACE TABLE mig_t003 (id INT UNSIGNED PRIMARY KEY) IGNORE AS
  {R_T003}
  UNION SELECT T005_T003_Id FROM mig_t005 JOIN T005 ON T005_Id = id WHERE T005_T003_Id > 0;

DELETE FROM T002  WHERE T002_Id       NOT IN (SELECT id FROM mig_t002);
DELETE FROM T002A WHERE T002A_T002_Id NOT IN (SELECT id FROM mig_t002);
DELETE FROM T015  WHERE T015_Id       NOT IN (SELECT id FROM mig_t015);
DELETE FROM T015A WHERE T015A_T015_Id NOT IN (SELECT id FROM mig_t015);
DELETE FROM T007  WHERE T007_Id       NOT IN (SELECT id FROM mig_t007);
DELETE FROM T007A WHERE T007A_T007_Id NOT IN (SELECT id FROM mig_t007);
DELETE FROM T008  WHERE T008_T007_Id  NOT IN (SELECT id FROM mig_t007);
DELETE FROM T008A WHERE T008A_T008_Id NOT IN (SELECT T008_Id FROM T008);
DELETE FROM T005  WHERE T005_Id       NOT IN (SELECT id FROM mig_t005);
DELETE FROM T005A WHERE T005A_T005_Id NOT IN (SELECT id FROM mig_t005);
DELETE FROM T006  WHERE T006_T005_Id  NOT IN (SELECT id FROM mig_t005);
DELETE FROM T006A WHERE T006A_T006_Id NOT IN (SELECT T006_Id FROM T006);
DELETE FROM T003  WHERE T003_Id       NOT IN (SELECT id FROM mig_t003);
DELETE FROM T003A WHERE T003A_T003_Id NOT IN (SELECT id FROM mig_t003);
DELETE FROM T004  WHERE T004_T003_Id  NOT IN (SELECT id FROM mig_t003);
DELETE FROM T004A WHERE T004A_T004_Id NOT IN (SELECT T004_Id FROM T004);

-- 2. Produtos: ativos com código + os que o movimento usa. Marcas e D009 da empresa {EMP} vão junto.
CREATE OR REPLACE TABLE mig_d001 (id INT UNSIGNED PRIMARY KEY) IGNORE AS
  -- Regra do João: ativo e com código de produto preenchido (nem vazio nem '0').
  SELECT D001_Id id FROM D001 WHERE IFNULL(D001_Flag_Ativo, 'S') <> 'N'
    AND IFNULL(D001_Codigo_Produto, '') NOT IN ('', '0')
  UNION SELECT D009_D001_Id FROM D009 WHERE D009_Id IN (
        SELECT T004_D009_Id FROM T004 UNION SELECT T006_D009_Id FROM T006 UNION SELECT T008_D009_Id FROM T008)
  UNION SELECT D049_D001_Id FROM D049 WHERE D049_Id IN (SELECT T006_D049_Id FROM T006);
DELETE FROM D001  WHERE D001_Id       NOT IN (SELECT id FROM mig_d001);
DELETE FROM D001A WHERE D001A_D001_Id NOT IN (SELECT id FROM mig_d001);
DELETE FROM D049  WHERE D049_D001_Id  NOT IN (SELECT id FROM mig_d001);
DELETE FROM D049A WHERE D049A_D049_Id NOT IN (SELECT D049_Id FROM D049);
DELETE FROM D009  WHERE D009_C004_Id <> {EMP} OR D009_D001_Id NOT IN (SELECT id FROM mig_d001);
DELETE FROM D009A WHERE D009A_D009_Id NOT IN (SELECT D009_Id FROM D009);

-- 3. NCM: ativos + os que produto e item usam
CREATE OR REPLACE TABLE mig_d005 (id INT UNSIGNED PRIMARY KEY) IGNORE AS
  SELECT D005_Id id FROM D005 WHERE IFNULL(D005_Flag_Ativo, 'S') <> 'N'
  UNION SELECT D001_D005_Id FROM D001 WHERE D001_D005_Id > 0
  UNION SELECT T004_D005_Id FROM T004 WHERE T004_D005_Id > 0
  UNION SELECT T006_D005_Id FROM T006 WHERE T006_D005_Id > 0
  UNION SELECT T008_D005_Id FROM T008 WHERE T008_D005_Id > 0;
DELETE FROM D005 WHERE D005_Id NOT IN (SELECT id FROM mig_d005);

-- 4. Clientes e fornecedores: ativos + os que o movimento e os produtos usam
CREATE OR REPLACE TABLE mig_d024 (id INT UNSIGNED PRIMARY KEY) IGNORE AS
  SELECT D024_Id id FROM D024 WHERE IFNULL(D024_Flag_Ativo, 'S') <> 'N'
  UNION SELECT T003_D024_Id FROM T003 WHERE T003_D024_Id > 0
  UNION SELECT T004_D024_Id FROM T004 WHERE T004_D024_Id > 0
  UNION SELECT T005_D024_Id FROM T005 WHERE T005_D024_Id > 0
  UNION SELECT T005_D024_Id_Nfe FROM T005 WHERE T005_D024_Id_Nfe > 0
  UNION SELECT T005_D024_Id_Contas FROM T005 WHERE T005_D024_Id_Contas > 0
  UNION SELECT T006_D024_Id FROM T006 WHERE T006_D024_Id > 0
  UNION SELECT T007_D024_Id FROM T007 WHERE T007_D024_Id > 0
  UNION SELECT T002_D024_Id FROM T002 WHERE T002_D024_Id > 0
  UNION SELECT T015_D024_Id FROM T015 WHERE T015_D024_Id > 0
  UNION SELECT D009_D024_Id FROM D009 WHERE D009_D024_Id > 0
  UNION SELECT D049_D024_Id FROM D049 WHERE D049_D024_Id > 0;
DELETE FROM D024  WHERE D024_Id       NOT IN (SELECT id FROM mig_d024);
DELETE FROM D024A WHERE D024A_D024_Id NOT IN (SELECT id FROM mig_d024);

-- 5. Usuários: ativos + os vendedores do movimento
CREATE OR REPLACE TABLE mig_c007 (id INT UNSIGNED PRIMARY KEY) IGNORE AS
  SELECT C007_Id id FROM C007 WHERE IFNULL(C007_Ativo, 'S') <> 'N'
  UNION SELECT T003_C007_Id_Vendedor_Interno FROM T003 WHERE T003_C007_Id_Vendedor_Interno > 0
  UNION SELECT T003_C007_Id_Vendedor_Externo FROM T003 WHERE T003_C007_Id_Vendedor_Externo > 0
  UNION SELECT T003_C007_Id FROM T003 WHERE T003_C007_Id > 0
  UNION SELECT T005_C007_Id_Vendedor_Interno FROM T005 WHERE T005_C007_Id_Vendedor_Interno > 0
  UNION SELECT T005_C007_Id_Vendedor_Externo FROM T005 WHERE T005_C007_Id_Vendedor_Externo > 0
  UNION SELECT T005_C007_Id FROM T005 WHERE T005_C007_Id > 0
  UNION SELECT T007_C007_Id_Vendedor_Interno FROM T007 WHERE T007_C007_Id_Vendedor_Interno > 0
  UNION SELECT T007_C007_Id_Vendedor_Externo FROM T007 WHERE T007_C007_Id_Vendedor_Externo > 0
  UNION SELECT T007_C007_Id FROM T007 WHERE T007_C007_Id > 0;
DELETE FROM C007 WHERE C007_Id NOT IN (SELECT id FROM mig_c007);

-- 6. Fiscal da empresa {EMP}. CFOP: o inativo fica, com a flag, porque cliente e item apontam para ele.
DELETE FROM D006  WHERE IFNULL(D006_C004_Id, 0) NOT IN (0, {EMP});
DELETE FROM D006A WHERE D006A_D006_Id NOT IN (SELECT D006_Id FROM D006);
DELETE FROM D053  WHERE D053_C004_Id <> {EMP};

-- 7. Segredos: não vão para a Base
UPDATE C007 SET C007_Senha = '', C007_Senha_Especial = '', C007_Senha_Anterior_1 = '', C007_Senha_Anterior_2 = '',
                C007_Senha_Anterior_3 = '', C007_Email_SMTP_Senha = '', C007_Banco_Senha = '',
                C007_Token_Trello = '', C007_Token_Pipe_Drive = '';
UPDATE D024 SET D024_Senha_Acesso = '';

DROP TABLE mig_t002, mig_t015, mig_t007, mig_t005, mig_t003, mig_d001, mig_d005, mig_d024, mig_c007;
"""]
open("recorte.sql", "w", encoding="utf-8", newline="\n").write("\n".join(L))
print("gerados: conjuntos.tsv, filtros-producao.tsv, tabelas-inteiras.txt, recorte.sql, contagens.sql")
