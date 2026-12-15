---
status: superseded by 0044
---

# Gerar NF-e da Expedição continua no navegador pelo faturamento em lote do Hardness

A geração da nota (`VEN012::gerarNotaFiscal`, cerca de 3.000 linhas, mais a totalização e a fila de transmissão) é a maior regra do fluxo de vendas. Em 13/12/2026 o Jhon decidiu migrar NF-e aos poucos e pôr o fluxo inteiro na frente do vendedor de teste na semana seguinte.

O Gerar Notas Fiscais do Hardness já tem um faturamento em lote que gera a nota sem o formulário de emissão: `ven012PrepararFaturamentoLote` monta o formulário com o padrão do pedido, e o navegador chama, pedido a pedido, `gerarNFValidacaoFormulario`, `gerarNFTotalizarPedido`, `gerarNotaFiscal`, `gerarNFTotalizar` e `ven012FinalizarFaturamentoLote` (`src/hardness3/prog/ven/ven012/grid.php:316-420`). A nota vai para a fila Enviar NFe para Sefaz e o pedido para Aguardando coleta, como hoje.

O **Gerar NF-e** da aba Emitir NF da Expedição nova (`est/expedicao`, C029 17) usa esse caminho. As rotas do `ven012` só respondem à sessão do Hardness no navegador, então o comando ganhou uma continuação: o servidor confere a etapa (3, ou qualquer uma com `pedidoGerarNFEmQualquerStatus`), marca os pedidos (`T005_Flag_Marcado`, que o lote exige) e responde `ok` com `continuar: {nome, chaves}`. A janela do comando carrega a continuação registrada em `frontend/src/desktop/livres/registro.ts` (`CONTINUACOES`), mostra o andamento e, no fim, o que deu certo e o que não deu. A ponte é `frontend/src/desktop/livres/est/gerar-nfe-legado.ts`.

## Considered Options

- Abrir a janela legada do Gerar Notas Fiscais. A pessoa sairia da tela nova para achar o pedido de novo na lista do legado.
- Chamar o `VEN012` pelo servidor novo. Ele depende das globais e do `mysql_*` do Hardness.

## Consequences

- O formulário de emissão (natureza, parcelas, observação da nota) não aparece: vale o padrão do pedido, como no lote. Para mudar algo, segue o Gerar Notas Fiscais do legado.
- Fechar a janela no meio não desfaz o que já saiu para o legado; o botão fica preso até o fim. Comunicação cortada para o lote, como no legado, para não gerar a nota duas vezes.
- A continuação no navegador é do framework e serve a outras pontes. `gerar-nfe-legado.ts` sai quando o `VEN012` migrar.
