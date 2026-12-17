# Migração da produção legada para o sistema novo

Traz da produção do Hardness (MySQL antigo, só leitura) para o banco do sistema novo (MariaDB no Coolify) o que os vendedores precisam para trabalhar: cadastros e os últimos 3 meses de movimento. A nota fiscal do sistema novo sai em homologação.

A produção legada só é lida, com o usuário readonly. Toda escrita acontece no banco do sistema novo, primeiro num banco à parte (`migracao`) e só no fim no banco do sistema.

## Regras (decididas em 2026-12-11)

- **Movimento** (orçamento, pedido, nota, títulos): só os 3 meses (`CORTE`), só a empresa 1, a Fixar Industrial (`EMP`). Ficam fora os pedidos do cliente de marketplace 26244, "FATURAMENTO MKT" (`MKT`), e também as notas e os títulos desses pedidos. Um título dos 3 meses traz a nota e o pedido dele, e um pedido traz o orçamento, mesmo que sejam mais antigos.
- **Cadastros**: todos, menos os inativos. Um inativo fica quando o movimento dos 3 meses aponta para ele. O inativo é marcado assim, conforme as telas do Hardness:
  - `D024_Flag_Ativo = 'N'`;
  - `D001_Flag_Ativo = 'N'` (NULL conta como ativo);
  - `D005_Flag_Ativo = 'N'`;
  - `C007_Ativo = 'N'`.
- **Produto**: a decisão é pela `D001`. Entra o produto ativo com `D001_Codigo_Produto` preenchido (nem vazio nem `'0'`). Na produção, em 2026-12-11, foram 15.155. As marcas (`D049`) e o produto da empresa 1 (`D009`) vão junto com ele.
- **Fiscal**: CFOP (`D006`) da empresa 1 e o sem empresa, com o inativo dentro (cliente e item apontam para ele). ICMS (`D053`) da empresa 1. Inteiras: regras de CFOP (`D137`), NCM por empresa com ST e IPI (`D149`), IBPT (`D165`), pauta da marca (`D041`), conversão de unidade (`D184`) e bancos (`D062`).
- **Apoio** (unidade, marca, transportadora…): inteiras, com a flag de ativo como está.
- **Segredos**: as senhas e os tokens da `C007` e a `D024_Senha_Acesso` chegam vazios.

As regras ficam no `regras.py`. Ele gera `conjuntos.tsv`, `filtros-producao.tsv`, `tabelas-inteiras.txt`, `recorte.sql` e `contagens.sql`. Para mudar o corte, a empresa ou o marketplace, edite as constantes no topo e rode `python3 regras.py`. Na virada, use `CORTE` = hoje menos 3 meses.

## Como rodar no servidor do Coolify

O `docker-compose.prod.yml` sobe o contêiner `migracao` com esta pasta e a `infra/banco`. No Coolify, abra o terminal do contêiner `migracao-…` e rode os comandos abaixo a partir de `/fixar-erp`, onde ele já começa. O banco do sistema não tem porta publicada: os scripts falam com ele por `docker exec`, pelo socket do Docker do servidor que o contêiner monta. Fora do Coolify, vale um checkout do repositório num servidor com Docker.

Os dumps ficam em `/root/migracao-dumps` do servidor, montada no mesmo caminho dentro do contêiner. Use sempre esse `-d`.

1. **Baixar** da produção legada. É só leitura, e pode ser interrompido e rodado de novo, porque continua de onde parou:

   ```bash
   bash ferramentas/migracao/baixar.sh -s <servidor da produção> -u <usuário readonly> -b <banco> -d /root/migracao-dumps
   ```

   - **Senha:** é pedida sem eco.
   - **Tabelas pequenas:** vêm inteiras, em pedaços pela chave.
   - **Tabelas grandes** (notas e itens): a lista dos pais que entram sai uma vez da produção, em `_conjuntos/`. Os itens saem por lote de pais, pelo índice.
   - **Conexão:** a produção derruba consulta longa (erro 2013), e é por isso que nada sai numa consulta só.
   - **Se o servidor do Coolify não alcançar a produção legada**, rode o mesmo script no WSL e copie a pasta de dumps para o servidor com `scp -r`.

2. **Preparar e conferir**. Não grava no banco do sistema:

   ```bash
   docker ps --format '{{.Names}}'          # o nome do contêiner do banco do fixar-erp
   bash ferramentas/migracao/carregar.sh -c <contêiner do banco> -d /root/migracao-dumps
   ```

   O script cria o banco `migracao`, carrega os dumps e roda o recorte. Mostra as linhas de cada tabela antes e depois do recorte, e lista os vínculos órfãos. Os órfãos que apontam para movimento anterior aos 3 meses são esperados, por exemplo pedido de origem e título agrupado. Já um órfão de produto, cliente ou NCM indica tabela ou linha faltando.

3. **Gravar** no banco do sistema:

   ```bash
   bash ferramentas/migracao/carregar.sh -c <contêiner do banco> -d /root/migracao-dumps --aplicar
   ```

   - **Backup:** faz backup do banco do sistema na pasta de dumps e para se o backup sair incompleto.
   - **Troca:** troca o conteúdo de cada tabela migrada pelo do `migracao`. Na `C007`, só substitui os ids que vêm, e os usuários que já existem no sistema novo ficam.
   - **Geografia:** aplica `infra/banco/geografia-e-tributos.sql` e `unificar-cidades.sh`, que o `docker-compose.prod.yml` não aplica.

4. **Depois**: definir a senha de cada vendedor (a `C007` chega sem senha), pôr a empresa 1 em homologação com o certificado dela e testar com um vendedor: cliente, preço, orçamento, pedido e nota. O banco `migracao` fica para conferência e sai com `DROP DATABASE migracao`.

Para a virada, repita os passos 1 a 3 com uma pasta de dumps nova.

## Trazer só uma tabela que faltou

Quando uma tabela não veio na carga (as regras fiscais `d137`, `d149`, `d165`, `d041`, `d184` e `d062` faltaram na de 2026-12-11), dá para trazer só ela sem mexer no resto do banco do sistema. O resto inclui o que já foi lançado nele depois da carga. Ponha a tabela no `INTEIRAS` do `regras.py`, rode `python3 regras.py` e passe o nome dela nos dois scripts:

```bash
bash ferramentas/migracao/baixar.sh -s <servidor> -u <readonly> -b <banco> -d /root/migracao-dumps d137 d149
bash ferramentas/migracao/carregar.sh -c <contêiner do banco> -d /root/migracao-dumps d137 d149            # confere
bash ferramentas/migracao/carregar.sh -c <contêiner do banco> -d /root/migracao-dumps --aplicar d137 d149  # grava
```

O `carregar.sh` com tabelas só troca o conteúdo delas (com backup antes). Ele também pula a geografia e recusa tabela que tem recorte no `recorte.sql`, porque o movimento só vem na carga inteira.

## Trazer as compras (S.R.M.)

As compras não vieram na carga de 2026-12-11. Elas entram por lote filtrado na produção (os mesmos 3 meses da empresa 1, sem recorte local), então vêm sozinhas, sem mexer no resto:

```bash
bash ferramentas/migracao/baixar.sh -s <servidor> -u <readonly> -b <banco> -d /root/migracao-dumps t013 t013a t085 t084 t084a t224 t224a t225 t225a t204 t226 t228 t230 t231 t218 t218a t219 t219a t202 t220 t221 t222 t223 t139 t208 t209 t212 t232 t238 t240 t241
bash ferramentas/migracao/carregar.sh -c <contêiner do banco> -d /root/migracao-dumps t013 t013a t085 t084 t084a t224 t224a t225 t225a t204 t226 t228 t230 t231 t218 t218a t219 t219a t202 t220 t221 t222 t223 t139 t208 t209 t212 t232 t238 t240 t241            # confere
bash ferramentas/migracao/carregar.sh -c <contêiner do banco> -d /root/migracao-dumps --aplicar t013 t013a t085 t084 t084a t224 t224a t225 t225a t204 t226 t228 t230 t231 t218 t218a t219 t219a t202 t220 t221 t222 t223 t139 t208 t209 t212 t232 t238 t240 t241  # grava
```

As tabelas vão escritas em cada linha, sem variável: num terminal novo a variável estaria vazia.

A nota recebida entra pela data de entrada; a ordem de compra pela emissão e também quando um item de nota dos 3 meses aponta para ela; a cotação pela emissão e quando uma dessas ordens veio dela.

## Conferência antes de baixar

O `contagens.sql` tem as mesmas regras em `COUNT`, para rodar no Beekeeper, uma consulta por vez. A produção é MySQL antigo: não aceita `WITH`.

## Mapa das tabelas

### Cada item do pedido e a sua tabela

| Item | Tabela | Auxiliar `<T>A` | Como foi confirmado |
|---|---|---|---|
| Clientes e Fornecedores | `D024` (`D024_Flag_Cliente` / `D024_Flag_Fornecedor` = S) | `D024A` | `backend/prog/cad/clientes/Tela.php:8`, `backend/prog/cad/fornecedores/Tela.php:8` |
| Produtos | `D001` (produto), `D049` (marca do produto), `D009` (produto por empresa: preço e estoque) | `D001A`, `D049A`, `D009A` | `backend/prog/cad/produtos/Tela.php:8`, `Formulario.php:14`, ADR 0026 |
| Orçamentos | `T003` + itens `T004` (`T004_T003_Id`) | `T003A`, `T004A` | `src/hardness3/prog/ven/ven001` (T003 com 88 refs, T004 com 69) |
| Pedidos | `T005` + itens `T006` (`T006_T005_Id`) | `T005A`, `T006A` | `src/hardness3/prog/ven/ven002` (T005 com 99, T006 com 65) |
| Notas Fiscais | `T007` + itens `T008` (`T008_T007_Id`) | `T007A`, `T008A` | `src/hardness3/prog/ven/ven003` (T007 com 98, T008 com 42), menu `c029 16` |
| Contas a Receber | `T002` | `T002A` | `src/hardness3/prog/fin/fin001`, menu `c029 35` |
| Contas a Pagar | `T015` | `T015A` | `src/hardness3/prog/fin/fin002`, menu `c029 36` |
| CFOP | `D006` | `D006A` (comentário "Auxiliar_Cfop") | `backend/prog/fis/cfop` |
| NCM | `D005` (`D005_Classificacao_Fiscal`) | não existe | `src/hardness3/prog/fis/fis003`, `backend/prog/fis/ncmgrupo` |
| ICMS | `D053` (uma linha por UF, `D053_D018_Id`) | não existe | `backend/prog/fis/icms` |

A auxiliar se liga pela `<T>A_<T>_Id`, por exemplo `D001A_D001_Id` e `T005A_T005_Id`. Ela vai junto com a tabela principal, porque é nela que o Hardness grava o resto da ficha (ADR 0026).

### Vínculos entre os itens

Movimento (a seta lê "aponta para"):

```
T004 (item orçamento) ─T004_T003_Id─▶ T003 (orçamento)
T006 (item pedido)    ─T006_T005_Id─▶ T005 (pedido) ─T005_T003_Id─▶ T003
                      ─T006_T004_Id─▶ T004
T008 (item nota)      ─T008_T007_Id─▶ T007 (nota)   ─T007_T005_Id─▶ T005
                      ─T008_T006_Id─▶ T006
T002 (receber) ─T002_T007_Id─▶ T007   ─T002_T005_Id─▶ T005
T015 (pagar)   ─T015_T007_Id─▶ T007
```

Do movimento para os cadastros:

- Cliente ou fornecedor: `T003_D024_Id`, `T005_D024_Id`, `T005_D024_Id_Nfe`, `T005_D024_Id_Contas`, `T007_D024_Id`, `T002_D024_Id`, `T015_D024_Id`, e também `T004/T006_D024_Id`.
- Produto: os itens apontam para a `D009`, não para a `D001`. As colunas são `T004_D009_Id`, `T006_D009_Id`, `T008_D009_Id` e as variantes `_Loja`, `_Kit`, `_Comprar` e `_Pendencia`. A partir daí, `D009_D001_Id` → `D001`, `D009_D049_Id` → `D049` e `D049_D001_Id` → `D001`. A `T006` também tem `T006_D049_Id`.
- NCM: `D001_D005_Id`, e também nos itens (`T004/T006/T008_D005_Id` e `_D005_Id_Info`).
- CFOP: `T003/T005/T007_D006_Id`, `T004/T006/T008_D006_Id`, `D024_D006_Id`.
- Os cadastros apontam para cidade e UF (`D024_D020_Id`, `D024_D018_Id`). A Base já tem essas tabelas pelo `geografia-e-tributos.sql`, e a cidade passa pelo de-para (ADR 0012).

### Tabelas de apoio que vão inteiras

As linhas migradas apontam para tabelas que, na Base, estão vazias. A fotografia não traz dados delas, e `geografia-e-tributos.sql` só traz D018, D020, D030, D059 e D088. São cadastros pequenos, então a cópia é inteira, sem filtro:

| Tabela | Assunto (pelo nome da coluna ou pela tela) | Quem aponta |
|---|---|---|
| D002, D003, D015, D060 | descrição, linha, grupo e cadastro de grupos do produto | D001 |
| D004 | locação | D009, itens |
| D037 | unidade | D001, D005, itens |
| D082 | marca | D049, itens |
| D014, D073, D058, D188 | plano de contas / centro de custos / referências do CFOP | D006, T002, T015 |
| D021 | representante | D024, T003/T005/T007 |
| D022, D022A | transportadora e a extensão dela (ativo e prioridade) | D024, T003/T005/T007 |
| D027 | taxa / condição | D024, T002, T003/T005/T007 |
| D013, D036, D040, D044, D047, D116, D146, D148 | contato, e-commerce, máquina, motivo e outras | movimento |
| D007, D031, D032 | banco, portador e plano | T002, T015 |
| C008, T014, T075 (a T001, histórico de estoque, vem só nos lançamentos que a D009 da empresa 1 aponta) | referências do movimento e do produto | vários |

Essa lista é o que se vê nas colunas. Quem fecha a lista é a checagem de órfãos da seção 6, que mostra qualquer tabela que tenha faltado.

**C004 (empresa) e C007 (usuário/vendedor).** O banco do sistema nasce com uma linha de cada. O movimento aponta para os vendedores (`T003/T005/T007_C007_Id_Vendedor_*`) e para a empresa da produção.

- A `C007` precisa vir, mas sem as colunas de segredo: `C007_Senha`, `C007_Senha_Especial`, `C007_Senha_Anterior_1..3`, `C007_Email_SMTP_Senha`, `C007_Banco_Senha`, `C007_Token_Trello` e `C007_Token_Pipe_Drive`. O `recorte.sql` zera essas colunas no banco `migracao`, antes da gravação. A `D024` tem `D024_Senha_Acesso`, que recebe o mesmo tratamento.
- A `C004` não é migrada: a empresa 1 do banco do sistema precisa ser a mesma da produção (id 1).

## Trazer a cobrança (boletos, remessas e retornos)

A carga de 2026-12-11 não trouxe a cobrança, e a tela Boletos (nova) ficava vazia. Ela entra por lote filtrado na produção, sem recorte local: os boletos (`T117`, `T117A`) dos títulos que entram e as remessas (`T035`) e os retornos (`T037`, `T038`) dos 3 meses da empresa 1. Os retornos servem também para o sistema novo recusar um arquivo que o Hardness já importou.

```bash
bash ferramentas/migracao/baixar.sh -s <servidor> -u <readonly> -b <banco> -d /root/migracao-dumps t117 t117a t035 t037 t038
bash ferramentas/migracao/carregar.sh -c <contêiner do banco> -d /root/migracao-dumps t117 t117a t035 t037 t038            # confere
bash ferramentas/migracao/carregar.sh -c <contêiner do banco> -d /root/migracao-dumps --aplicar t117 t117a t035 t037 t038  # grava
```

O `--aplicar` troca o conteúdo dessas tabelas: o que foi importado pela tela nova antes disso some.
