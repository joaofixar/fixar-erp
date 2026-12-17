# 0068 — Motor fiscal híbrido e simulador "por que esse imposto?"

Data: 17/12/2026

## Contexto

Parametrizar ICMS, NCM, CFOP e regras de CFOP no Hardness é difícil para o técnico contábil. As
tabelas herdadas misturam assuntos: a D006 (CFOP, 153 colunas) carrega um cenário fiscal inteiro, a
D137 (regras de CFOP) tem cerca de 30 critérios, a D053 (ICMS por UF) guarda "não contribuinte" e
"contribuinte" em Aliquota_ICMS_1 e _2 com reduções cruzadas, o MVA mora em texto
(D149_Regras_MVA), e a precedência produto → cliente → CFOP → UF só existe no código
(`Fx\Dominio\Fiscal\Icms`). Nada tem vigência. As telas fis/* novas são portes 1:1 dessas tabelas.

O Jhon pediu (17/12) telas próprias (matriz de UF para o ICMS, NCM, operações e regras) e comparou
reaproveitar as tabelas contra um motor do zero. O plano está no canvas "Motor fiscal e telas
fiscais" (https://claude.ai/artifact/55gBiuQinUQyRPC2BPQoza). Ele escolheu o caminho híbrido.

## Decisão

- **Modelo novo com vigência, cópia nas tabelas antigas.** As telas novas gravam num modelo próprio
  (operação, regra, alíquota por UF, perfil da NCM, protocolo de ST, tabelas oficiais), cada linha
  com início e fim de vigência. Enquanto houver tela legada que lê D006/D053/D137/D149 (NF manual,
  compras, CT-e, SPED), o modelo novo escreve uma cópia nelas. A cópia sai na fase 2 do projeto.
- **Motor na sombra até zero divergência.** O motor novo calcula ao lado do atual e compara; só
  troca quando os cenários de ouro e a conferência das notas recentes batem.
- **Fases.** 0: simulador e cenários de ouro sobre o cálculo atual (este ADR). 1: modelo novo e
  importadores oficiais (NCM Siscomex, TIPI, CEST, cClassTrib, IBPT, interestaduais). 2: telas
  Matriz ICMS, NCM, Operações e regras. 3: motor na sombra e troca. 4: desligar a cópia.

### Fase 0

- `Fx\Dominio\Fiscal\Trilha` anota, imposto por imposto, de onde veio cada número (tabela, coluna,
  regra que mandou). `Aliquotas::calcular` recebe a trilha opcional; `Icms::calcular` devolve
  também a `fonte`. Sem trilha, o cálculo é o mesmo de antes.
- `ImpostosDosItens::simular` monta o cabeçalho de um cenário (empresa, cliente, produto, CFOP,
  documento, data, faixa do Simples, origem) sem documento gravado e roda o mesmo cálculo.
- Tela **Simulador fiscal** (Fiscal, código SIF, permissão 41 da CFOP): `prog/fis/simulador` e
  `livres/fis/simulador.tsx`. CFOP vazio sai das regras (D137), como no orçamento. Não grava nada.
- **Cenários de ouro**: um JSON por nota real conferida pelo contador em
  `backend/ferramentas/cenarios-fiscais/` (formato em `modelo.json`: entrada do item e o que a nota diz
  por imposto). `backend/ferramentas/cenarios-fiscais.php` confere todos (só leitura) e lista as
  diferenças com a trilha. O mesmo conjunto confere o motor novo na fase 3.
- **Cenários dos XMLs**: o contador não tem como conferir notas uma a uma, então os XMLs de venda
  autorizados viram cenários (`backend/ferramentas/cenarios-do-xml.php`): um item por situação
  (CFOP, UF, indicador de IE, origem nacional/importada, grupo do ICMS, redução e NCM), com cliente
  e produto pelo CNPJ/CPF e pelo cProd (`Simulacao::resolver`). O primeiro lote
  (`fixar-xml-set-dez-2026.json`, 6.747 notas de 01/09 a 17/12/2026, 951 situações) mostra o que a
  Fixar pratica hoje. O XML é o que o Hardness calculou, não o certo: a diferença aponta onde olhar.

### Fase 1 (primeira parte)

- **Tabelas com vigência** (`infra/banco/tabelas-fiscais.sql`, o mesmo DDL em
  `Fx\Dominio\Fiscal\Oficial\Estrutura`): `fx_fis_ncm`, `fx_fis_tipi`, `fx_fis_cest`,
  `fx_fis_icms_uf` (matriz origem × destino; empresa 0 = oficial, empresa N = da empresa) e
  `fx_fis_importacao` (cada carga com fonte, versão, sha, vigência e o impacto). Linha vigente tem
  `fim` NULL. Alíquotas em texto com duas casas ("12.00"; "NT" na TIPI; vazio = sem valor).
- **Vigência** (`Oficial\Vigencia`): chave nova entra; valor diferente encerra a vigente na véspera e
  abre outra; a que some do arquivo é encerrada; linha que começa no mesmo dia ou antes é correção no
  lugar. Nada se apaga, então uma nota antiga recalcula com o que valia na data dela.
- **Fontes** (`Oficial\Fontes`): NCM pelo JSON do Portal Único Siscomex (baixa direto ou por
  arquivo); TIPI e CEST por planilha em CSV (não há arquivo de máquina estável); interestaduais pela
  regra das Resoluções do Senado 22/1989 e 13/2012; internas por UF a partir da D053 da empresa,
  como ponto de partida (não há fonte única).
- **Importador** (`backend/ferramentas/tabelas-fiscais.php`): sem `--aplicar` mostra o impacto;
  com ele grava numa transação. Só escreve nas fx_fis_*, nunca nas tabelas do Hardness.
- **Conferência** (`tabelas-fiscais.php conferir`): NCM de produto ativo fora da tabela vigente
  (rejeição na Sefaz), interestadual da D053 diferente do Senado, IPI da D149 diferente da TIPI e
  CEST da D149 que não existe para a NCM.
- **Simulador**: sem CFOP escolhido, as regras (D137) recebem o destino da mercadoria como no
  orçamento (o escolhido ou o padrão do cliente). Antes ia vazio, e regra que pede destino não
  casava: era a causa das notas que caíam na 6.101 na conferência.
- A cópia do modelo novo nas tabelas antigas entra com as telas (fase 2): até lá ninguém edita o
  modelo novo, só a importação.

## Consequências

- Quem parametriza vê por que um imposto saiu como saiu, sem abrir as tabelas.
- Divergência entre nota real e cálculo vira uma linha legível, antes de qualquer tela nova.
- A trilha é texto para pessoas: não é contrato. Teste olha a alíquota e o valor, e só procura
  palavras-chave na trilha.
- Os valores do simulador são de conferência (item cheio, sem frete, seguro nem desconto).
