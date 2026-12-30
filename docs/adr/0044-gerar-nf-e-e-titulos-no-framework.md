---
status: accepted
---

# Gerar NF-e e títulos a receber no framework

Quarta das seis pontes do fluxo de vendas (ADR 0041, 0042, 0043). O Emitir NF-e da Expedição nova marcava os pedidos e o navegador rodava o faturamento em lote do ven012 (`gerar-nfe-legado.ts`, ADR 0037): validação, `VEN012::gerarNotaFiscal` (VEN012.php:3737), `gerarNFTotalizar` (ven012/form_func-ajax.php:926) e `gerarNFContas` (VEN012.php:2348). Substitui a ADR 0037.

Decisão:

- `Fx\Dominio\Fiscal\GeracaoDaNota::gerar` faz a nota no servidor, pedido a pedido, numa transação só: valida (`ValidacaoDaNota`, as mensagens numeradas do validaT005/T006/T090), numera (`NumeracaoDaNota`, a C004 por tipo de documento, com as travas de número faltando ou repetido, CNPJ e base da empresa), monta a observação fiscal (`ObservacaoDaNota`, com os modelos `[CAMPO]` e `[FORMULA: ...]` por um analisador de contas em vez do `eval`), recalcula os impostos (ADR 0041) e copia pedido e itens para T007/T007A/T008/T008A, parcelas (T118), histórico de estoque (T001 pela separação da T238), ST de compra consumido (T290/T289), totaliza pelas rotinas do banco, grava o último número, o histórico do pedido (T178) e o relacionamento do cliente (D085). O pedido vai a Aguardando coleta (4).
- `Fx\Dominio\Estoque\Historico::reprocessarVenda` porta o `CAD002::D001_reprocessa_historico` no modo de venda: refaz os saldos por locação e o estoque do produto.
- `Fx\Dominio\Financeiro\TitulosDaNota` gera os títulos a receber (T002) das parcelas, com desconto de tabela (T020) e baixa automática do portador. O boleto não é gerado aqui: sai depois pelo financeiro antigo (FIN005).
- `Fx\Dominio\Financeiro\TitulosAPagarDaNota` gera o título a pagar (T015) do ST, com a C031 `gerarStContasPagar`, e, na nota sem pedido, os das parcelas do CFOP que gera contas a pagar.
- As cópias pedido → nota rodam em `NO_ENGINE_SUBSTITUTION`, como o Hardness: o pedido do legado tem NULL em coluna que a nota não aceita. O resto da transação segue no modo estrito.
- O comando `gerarNfe` da Expedição gera e, das notas geradas, já manda para a fila de transmissão (Jhon, 15/12). Um pedido recusado não para os outros. Saíram `gerar-nfe-legado.ts`, `jsonp-legado.ts` e a marca `T005_Flag_Marcado`; o registro de continuações fica vazio.

Fica de fora, recusado com aviso para gerar pelo sistema antigo: cupom fiscal (ACP 4), CFOP de entrada ou que gera contas a pagar, configuração sem separação, estoque da matriz e Correios. A transmissão continua pela fila `global.Q001` até a quinta ponte (sped-nfe).
