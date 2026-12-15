---
status: accepted
---

# Liberar para Expedição é nativo

Terceira das seis pontes do fluxo de vendas (ADR 0041, 0042). O botão Liberar para Expedição da janela do C.R.M. conferia os dados e a alçada pelo ven002 e chamava o `VEN002::faturarPedido` (VEN002.php:2256) pelo navegador (`faturar-legado.ts`, ADR 0036); depois o comando `separar` levava o pedido à Separação.

Decisão:

- `Fx\Prog\Ven\Crm\Liberacao` faz o caminho inteiro no servidor, no comando `liberar`: permissão (C029 299), status liberável (os mesmos do legado: vazio, 0, 9, 14, 15, 22 e 26), dados do pedido (`verificaDadosPedido`: CFOP, NCM, origem, ordem de compra, código do cliente, rateio do frete, forma de pagamento), alçada (`AlcadaDaSessao`, ADR 0042) e as validações do `faturarPedido` que valem na Fixar (portador, preço, transportadora, data de entrega, ordem de compra, cadastro do cliente, ACP).
- Sem `confirmado=S` o comando só pergunta. Fora da alçada responde `erros.alcada` com o motivo, e a janela oferece Pedir aprovação (comando `pedirAnalise`: status 13, liberação 1, linha na T178).
- `AnaliseDeCredito` porta o `verificaCreditoLiberado` (VEN002.php:6964): portadores liberados e não liberados, duplicatas atrasadas, cliente bloqueado, saldo do limite (títulos em aberto e pedidos sem nota), pré-cadastro, primeira venda e o que pede a segunda análise (prazo, desconto, valor, cliente ou portador diferente do que o crédito liberou, emissão antiga).
- Numa transação: reserva e confere o estoque (`Separacao::reservarEConferir`, o mesmo do `separar`), grava "Liberou para expedição" na T178 e põe o pedido na Separação (ou na Conferência/Emitir NF, conforme a C031) com a distribuição (T185). Com restrição de crédito vai ao Financeiro (6) com o motivo e a linha "Enviado para análise de crédito".
- Saiu `faturar-legado.ts`. Não existe mais a etapa Imprimir (status 1) no caminho novo.

Fica de fora, recusado com aviso: item com estoque de outra empresa (pedido de transporte e pedido para a matriz). O validador de NF-e do legado (`validarNFEFaturarPedido`) só avisava e não roda.
