---
status: accepted
---

# Análises comerciais negam no servidor novo e aprovam pela ponte com o Hardness

> O Aprovar pela ponte foi trocado pelo nativo no ADR 0042.

A Análise de Orçamento (`ven005`, C029 18) e a Análise de Pedido (`ven013`, C029 99) são as filas da alçada: o orçamento que pediu aprovação (`T003_Flag_Status_Liberacao` 1) e o pedido que o Liberar para Expedição mandou para Analise Com. (`T005_Flag_Status` 13). Quem tem `C007_Flag_Vendedor` D vê todas as alçadas; os outros, só a sua (`ven005/grid.php:63`, `ven013/grid.php:62`).

As duas viraram telas novas (`ven/analiseorcamento` e `ven/analisepedido`), com a regra comum em `backend/prog/ven/crm/Analise.php`:

- **Negar** é nativo: os `UPDATE` de `VEN005::ven005NaoLiberarOrcamento` e `VEN013::ven013NaoLiberarPedido` (mais a linha da T178 no pedido), com o motivo obrigatório e cabido no latin1.
- **Aprovar** confere a fila e a alçada no servidor e segue no navegador pela rota do legado (`continuar`, ADR 0037), em `frontend/src/desktop/livres/ven/aprovar-legado.ts`. O orçamento calcula o desconto liberado pelo clube de benefícios (`VEN001::calculaPercentualDescontoOrcamento`) e o pedido pode faturar na hora (`C031 FaturarPedidoAposAnalisePedido`, `VEN002::faturarPedido`): regras grandes, que ainda não migraram.
- O clique na linha abre o documento na janela do C.R.M., só para leitura (`somenteLeitura`): a decisão fica na lista, como as colunas Negar e Aprovar do legado.

## Considered Options

- Portar o Aprovar inteiro. Arrastaria o cálculo de desconto do clube e o faturamento automático, que também servem ao C.R.M. e ao Liberar para Expedição.
- Manter as análises no legado. O vendedor de teste sairia do fluxo novo no meio do caminho.

## Consequences

- O Aprovar depende da sessão do Hardness no navegador, como o Gerar NF-e. `aprovar-legado.ts` sai quando as regras de desconto e de faturamento migrarem.
- A Análise de Pedido responde sempre `code` false (`ven013/grid_func-ajax.php:23`): a ponte lê "aprovado com sucesso" no texto para saber se deu certo.
