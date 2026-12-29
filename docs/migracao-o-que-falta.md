# O que falta para sair do Hardness

Levantado em 17/12/2026 e atualizado em 29/12/2026, sobre a `master` (`f9efcc9b`). A conta é o menu vivo, `backend/menu/entradas.php`. Ela conta entradas, não esforço: PDV e Importação pesam mais que um cadastro.

| Grupo | Framework | Hardness | Só do usuário 63 (Hardness) |
|---|---|---|---|
| Cadastros | 12 | 0 | 0 |
| Vendas | 6 | 5 | 0 |
| Estoque | 8 | 1 | 0 |
| Financeiro | 9 | 0 | 0 |
| Fiscal | 12 | 6 | 0 |
| Comex | 1 | 1 | 0 |
| Contábil | 0 | 1 | 0 |
| Gerencial | 1 | 2 | 2 |
| Outros | 1 | 5 | 10 |
| Configuração | 11 | 3 | 4 |
| **Total (101)** | **61** | **24** | **16** |

São 61 de 101 entradas (60%). Sem as 16 do usuário 63 e as 9 fora do uso da Fixar, são 61 de 76 (80%), e faltam 15. Notas Fiscais conta dos dois lados, porque a nova e a antiga estão no menu.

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

Nas telas, duas coisas ainda prendem o Hardness, além das 40 entradas do menu:

1. A página logada ainda é a dele. `frontend/src/shell/legado.ts` é a ponte: empresa, usuário e cada tela antiga abrem por ali. O arquivo sai quando a última tela migrar (ADR 0034).
2. O acesso próprio já existe, mas login, menu e permissão continuam lendo o legado até `acessos.php virar` (ADR 0061).

Fora das telas, rotinas agendadas, REST API, webhooks, MCP, integrações e coletor ainda rodam no código do Hardness. O ADR 0021 deixa essa parte como está até a operação pedir outra coisa ou o Hardness ser desligado.

Dentro de telas que já migraram, um buraco combinado: a Conferência Cega não abre o faturamento do pedido.

## Menu que já é framework (61)

- **Cadastros:** Clientes, Fornecedores, Transportadoras, Representantes, Agenda, Produtos, Bancos/Caixas, Centro de Custos, Funcionários, Plano de Contas, Grupos, Certificados.
- **Vendas:** Orçamentos, Pedidos, Notas Fiscais (nova; a antiga continua ao lado), Análise de Orçamento, Análise de Pedido, Nota de Devolução (em 23/12: `ven/devolucaoemitidas`, com a origem recebidas na segunda aba; as mesmas duas telas do RMA).
- **Estoque:** S.R.M., Estoque, Expedição (nova), Notas Fiscais Recebidas, Conhecimentos, RMA, Análise de Ordem de compra, Conferência Cega.
- **Financeiro:** Contas a Receber (nova), Contas a Pagar (nova), Boletos (nova), Caixa e Bancos (nova), Análise de Crédito, Limite de Crédito (nova), Créditos Troca, Projeção Orçamentária, Serasa - Relato (remessa normal e conciliação).
- **Fiscal:** CFOP, NCM (regras da empresa e cadastro), ICMS, NCM por Grupo, Simples Nacional, Simulador fiscal, Países, Outros, as quatro exportações de XML (XNF, XNE, XCR, XCE).
- **Comex:** Análise PO (em 29/12: `imp/poanalise`, com a aprovação pelo limite de PO de cada pessoa).
- **Gerencial:** Relatórios (em 22/12: `rel/relatorios`, com o catálogo na lista própria e uma aba por relatório, 11 telas no lugar dos 21 do Hardness).
- **Outros:** Auditoria.
- **Configuração:** Usuários/Perfis, Empresas (em 21/12: lista, inativas, ficha, certificado digital, inclusão pela conta 63, rodapé, logos, a seção MDF-e e os avisos), Produtos, Condições de pagamento, Financeiro, Nota Fiscal, Periféricos, Comercial (em 21/12: `cad/comercialconfig`, com os Canais Prospecção Cliente na lista própria e uma aba por cadastro: Motivos Cancelamento, Tipos de Transporte, Moedas, Variáveis IPV, Tipo agenda, Status RMA e Tipo RMA; Pedidos Periódicos, Usuários B2B e Status Ordem Compra ficaram fora), MDF-e (em 21/12: `fis/mdfeconfig`, com os Veículos na lista própria e as abas Lacres e Seguradoras; a ficha da seguradora leva as apólices, e a da apólice as averbações), Comex (em 21/12: `cad/comexconfig`, com os Portos na lista própria e as abas Despachantes, Checklist de processos, Pacotes de despesas, com os valores na ficha, e Despesas), P.C.P. (em 22/12: `cad/pcpconfig`, com as Máquinas na lista própria e a aba Funções).

## Menu que ainda é Hardness (40)

Com back-end adiantado (6):

- **Notas Fiscais (NFS):** a tela nova (`ven/notas`) tem lista, ficha, DANFE, XML, e-mail, cancelamento, inutilização e carta de correção. O Incluir grava a NF-e sem pedido: cabeçalho, itens com o imposto calculado, transporte, parcelas e nota referenciada por chave. O Finalizar numera, baixa o estoque e gera os títulos, também na nota de devolução. O Transmitir põe a nota na fila da Sefaz, a mesma da Expedição, e a de devolução sai com a referência por item e o IPI devolvido; antes da autorização dá para pré-visualizar o DANFE, habilitar a edição (C029 214) e excluir, inclusive a nota que veio de pedido. A nota com CFOP que gera contas a pagar, com ST em contas a pagar ou de importação ainda se finaliza na antiga. Depois disso a NFS passa a abrir a nova.
- **Emitir Notas Fiscais da Loja (NFL):** sai do menu, e o código abre a Expedição na aba Emitir NF. Antes, conferir na produção se algum perfil tem a C029 17 sem a 20.
- **SPED Fiscal (SPF) e SPED Contribuições (SPC):** os blocos estão em `backend/dominio/Fiscal/SpedFiscal` e `SpedContribuicoes`. Falta o desenho da tela, a paridade de um mês com o Hardness e o validador da Receita.
- **Cidades (CID):** o back-end está em `fis/cidades` (cidades e bairros). A troca do menu está na branch `feat/cidades-no-menu` (só local em 22/12, sem push), fora da `master`, e deixa de fora a aba CEP (`global.W004`), que fica em outro banco.
- **Opções (OPC):** o back-end está em `cad/opcoes`, com todas as seções menos Integração, que fica fora: a Fixar não usa nenhuma, e as chaves continuam na C031, sem tela. Falta o desenho livre `frontend/src/desktop/livres/cad/opcoes.tsx`.

Sem substituta pronta (9):

- **Vendas:** C.R.M. antigo (CRM), Emails (EML), PDV. O PDV depende da NFC-e (modelo 65), que o framework ainda não emite.
- **Fiscal:** Exportação EBS (EBS).
- **Comex:** Importação (IMP). Prontos o cálculo do custo da D.I. (`Fx\Dominio\Comex\CustoDaImportacao`, ADR 0073), a tela da D.I., com lista, ficha, itens, despesas, Calcular, a geração da nota de entrada, a entrada no estoque, o Atualizar custo, os itens por XML e CSV e a associação deles com o produto, as L.I. com o arquivo para o LI Web, o checklist, os documentos, o e-mail, as contas a pagar e a receber do processo e a consulta da DUIMP no Portal Único (`imp/di`), e a da PO, com lista, ficha, itens, despesas, Calcular, PDF, envio para análise e cancelamento (`imp/po`), que gera a D.I. dos itens com saldo (`imp/gerardi`), e a Quotation, com lista, ficha, itens, despesas, Calcular, itens trazidos da OC, comparação do grupo e a geração da PO com o saldo baixado (`imp/quotation` e `imp/gerarpo`); faltam incluir itens numa D.I. já aberta, finalizar e transmitir a nota da D.I. e Compras internacionais, e o menu segue no Hardness.
- **Gerencial:** BI Dashboards (BID), API. As duas esperam o levantamento de uso na produção.
- **Configuração:** BI (CBI), Suporte Técnico (SUP).

Fora do uso da Fixar (9):

- P.C.P. de Estoque (PCP). A spec de Estoque deixou esta entrada no Hardness.
- Contábil (CTB): tabelas vazias na produção.
- Sintegra (SIN) e TXT NF-e (TNF): a operação não usa.
- Outros: Log Erros, Importação CSV, Exportar Dados PDV, Contratos Clientes, Email Whitelist.

Ferramentas só do usuário 63 (16):

- **Gerencial:** BI Hardness, BI Link.
- **Outros:** Atualização BD (Completo), Atualização BD (Rotinas), MySQL, Teclas de Atalho, Log Geral, Sistema, Copiar Tabelas, Log erros PHP, Correção NFC-e, Processos Banco Dados.
- **Configuração:** Personalizações, IDE, Exportar Personalizações, Fast Crud.

## S.R.M.

O menu já abre `est/srm`. A faixa tem cotação, análise de cotação, ordem, notas recebidas, compras de estoque e emergência, e-mail, pagar e conhecimentos. A ficha do fornecedor lista notas, produtos, XML, cotações, ordens, conhecimentos, pagar e e-mail.

As escritas já têm comando no código: gerar e editar cotação e OC, PDF, e-mail e WhatsApp, receber e cancelar a nota, anexar a carta de correção, WMS e importação de XML. Os tickets locais ainda marcam boa parte como aberta e estão atrás do código; falta conferir os critérios um a um.

O que as telas ainda mandam fazer no Hardness:

- Enviar, excluir e marcar e-mail pela aba Email (`est/emails/Regras.php`).
- Lançar e baixar título pela aba Pagar da faixa (`est/pagar/Regras.php`). O Contas a Pagar novo já existe; a mensagem é que ainda aponta para o antigo.
- Alterar o preço negociado de item de cotação ligado a orçamento ou pedido de venda (`est/cotacaoprodutos/Regras.php`).
- Alterar o frete de cotação com esses itens (`est/cotacoes/Regras.php`).

## Por onde continuar

1. Fechar o que está adiantado: Cidades, Opções, os dois SPED, NFL e o que falta em Notas Fiscais.
2. Importação, e o PDV com a NFC-e.
3. Fechar as quatro escritas do S.R.M. que ainda voltam ao Hardness.
4. Com a última tela fora, remover `legado.ts` e fazer a virada do acesso.
