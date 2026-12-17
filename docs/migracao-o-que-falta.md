# O que falta para sair do Hardness

Levantado em 17/12/2026, na branch `feat/srm`, depois de trazer a `master` (`ce8490c0`). A conta é o menu vivo, `backend/menu/entradas.php`: 105 entradas, 44 no framework novo, 61 ainda abrem o Hardness.

O mapa `docs/mapa-telas-front.md` é de 09/12/2026 e está atrás deste arquivo. Os tickets em `.scratch/` ficam fora do git: este relatório é o que viaja para outra máquina.

## O que chegou da master

- Vendas: contato, Preço 1, tributos, código do cliente e edição na célula do documento (ADR 0069).
- Fiscal: tabelas oficiais com vigência, e a conferência de CFOP usa o destino do item da nota. O simulador acompanha.
- S.R.M.: fila da análise de OC, Liberar na ordem e aprovação pelo limite de cada pessoa (`Alcada.php`).
- Acessos: a C029 ganha as permissões 14 e 98, que o menu já usava.
- Migração de dado: boletos, remessas e retornos (T117, T117A, T035, T037, T038).
- Desktop: a janela de um comando mostra a mensagem do servidor antes de fechar.

No merge, o menu de Estoque ficou o desta branch (Estoque, Expedição, Notas Recebidas, Conhecimentos, RMA, Análise de OC e Conferência Cega no framework). A ordem de compra ficou com os comandos dos dois lados, inclusive Liberar.

## Para a substituição acabar

Três coisas ainda prendem o Hardness, além das 61 entradas:

1. A página logada ainda é a dele. `frontend/src/shell/legado.ts` é a ponte: empresa, usuário e cada tela antiga abrem por ali. O arquivo sai quando a última tela migrar (ADR 0034).
2. O acesso próprio já existe, mas login, menu e permissão continuam lendo o legado até `acessos.php virar` (ADR 0061).
3. Quatro exportações de XML já têm tela no backend (`fis/xmlnfe`, `fis/xmlnfeentrada`, `est/xmlcte`, `est/xmlcteemitido`) e o menu ainda abre o Hardness (XNF, XNE, XCR, XCE).

Dentro de telas que já migraram, dois buracos combinados: o RMA não grava a nota fiscal de devolução (o botão antigo abre a janela da nota de venda, que segue no Hardness), e a Conferência Cega não abre o faturamento do pedido.

## Menu que já é framework (44)

- **Cadastros:** Clientes, Fornecedores, Transportadoras, Representantes, Agenda, Produtos, Bancos/Caixas, Centro de Custos, Funcionários, Plano de Contas, Grupos, Certificados.
- **Vendas:** Orçamentos, Pedidos, Análise de Orçamento, Análise de Pedido.
- **Estoque:** S.R.M., Estoque, Expedição (nova), Notas Fiscais Recebidas, Conhecimentos, RMA, Análise de Ordem de compra, Conferência Cega.
- **Financeiro:** Contas a Receber (nova), Contas a Pagar (nova), Boletos (nova), Caixa e Bancos (nova), Análise de Crédito, Limite de Crédito (nova).
- **Fiscal:** CFOP, ICMS, NCM por Grupo, Simples Nacional, Simulador fiscal, Países, Outros.
- **Outros:** Auditoria.
- **Configuração:** Usuários/Perfis, Produtos, Condições de pagamento, Financeiro, Nota Fiscal, Periféricos.

## Menu que ainda é Hardness (61)

A entrada nova já existe ao lado, e a antiga continua no menu:

- Contas a Receber (RCL), Contas a Pagar (PGL), Caixa e Bancos (CXL).

Operação, sem tela nova no menu:

- **Vendas:** C.R.M. antigo (CRM), Emails (EML), Notas Fiscais (NFS), Emitir Notas Fiscais da Loja (NFL), Nota de Devolução (DEV), PDV.
- **Financeiro:** Análise de Crédito da Nota (ACN), Projeção Orçamentária (PRJ), Cobranças (COB), Créditos Troca (CTR), Serasa (SER).
- **Fiscal:** NCM, Cidades, as quatro exportações de XML, SPED Contribuições, SPED Fiscal, Exportação EBS.
- **Comex:** Importação (IMP), Análise PO (APO).
- **Gerencial:** Relatórios, BI Dashboards, API, BI Hardness, BI Link.
- **Configuração:** Empresas, Comercial, P.C.P., Comex, MDF-e, BI, Suporte Técnico, Opções, Personalizações, IDE, Exportar Personalizações, Fast Crud.

Fora do uso da Fixar, ou ferramenta de suporte:

- P.C.P. de Estoque (PCP). A spec de Estoque deixou esta entrada no Hardness.
- Contábil (CTB): tabelas vazias na produção.
- Sintegra (SIN) e TXT NF-e (TNF): a operação não usa.
- Outros: Log Erros, Importação CSV, Exportar Dados PDV, Contratos Clientes, Email Whitelist, Atualização BD, MySQL, Teclas de Atalho, Log Geral, Sistema, Copiar Tabelas, Log erros PHP, Correção NFC-e, Processos de Banco.

## S.R.M.

O menu já abre `est/srm`. A faixa tem cotação, análise de cotação, ordem, notas recebidas, compras de estoque e emergência, e-mail, pagar e conhecimentos. A ficha do fornecedor lista notas, produtos, XML, cotações, ordens, conhecimentos, pagar e e-mail.

Os critérios que os tickets locais ainda deixam abertos são de escrita e de fechamento, não de lista: gerar e editar cotação e OC até o fim, documentos, PDF, e-mail e WhatsApp onde ainda faltar, finalizar e cancelar a nota, carta de correção, WMS, e tirar o que restar de ação do Hardness na faixa. O ticket 01 (faixa vazia e "S.R.M. (novo)" ao lado do antigo) está atrás do código: a faixa existe e o menu tem uma entrada só.

## Por onde continuar

1. Tirar do menu as três antigas que já têm a nova ao lado: Receber (RCL), Pagar (PGL) e Caixa (CXL), quando a nova cobrir o que a pessoa ainda faz na antiga.
2. Apontar as quatro exportações de XML para as telas que já existem.
3. Notas Fiscais de venda (NFS), Nota de Devolução (DEV) e o PDV. São o miolo de Vendas que ainda é Hardness.
4. Fechar as escritas do S.R.M. que a faixa ainda devolve ao Hardness.
5. NCM, Cidades, SPED, Importação e a configuração que a Fixar abre todo dia (Empresas, Opções).
6. Com a última tela fora, remover `legado.ts` e fazer a virada do acesso.
