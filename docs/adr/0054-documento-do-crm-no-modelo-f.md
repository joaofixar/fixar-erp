# 0054 — O documento do C.R.M. no modelo F

Data: 15/12/2026

## Contexto

O mockup do orçamento 174688 no modelo F põe os comandos numa barra no topo, o cabeçalho em
três colunas com o rótulo ao lado, a grade de itens no centro com a linha de inclusão embaixo, e
o resto nas regiões da bancada: TOTAIS, ITEM, ALÇADA e FLUXO no inspetor; PARCELAS, FRETE E
VOLUMES, HISTÓRICO e ANEXOS no painel. A ADR 0051 só levou a janela para a aba.

## Decisão

- A `Janela`, na aba, aceita `comandos` (a barra no topo, no lugar do rodapé) e `selos` (ao lado
  do título). A janela modal ignora os dois. A pergunta (liberar, descartar) segue no rodapé.
- O C.R.M. lê `useJanelaNaAba()`: o documento de cima da pilha, na bancada, desenha
  `CorpoNaBancada`; fora dela (análises, mostruário modal), o corpo de sempre.
- A condição de pagamento sobe ao cabeçalho; o portador fica na aba Parcelas; a observação ganha
  aba própria no painel. Erro de campo do frete abre o painel na aba dele.
- O próximo passo (Gerar pedido no orçamento, Liberar para expedição no pedido) fica no fim do
  FLUXO e na barra, com F9 (`ATALHOS.proximoPasso`).
- O item focado na grade alimenta a seção ITEM; Excluir item da barra remove o focado.
- Ficam de fora os comandos do mockup que ainda não existem (Duplicar, Desconto em lote,
  Imprimir) e a aba Impostos por item: entram quando houver o comando no servidor.
- `useRegiao` e `SecaoDoInspetor` moram em `tela/regiao.tsx`, leve, para o pedaço do C.R.M. não
  puxar a lista (o `import()` das telas livres segue no telas.js).

## Consequências

- O vendedor vê o orçamento como no mockup sem mudar o servidor. O mostruário mostra o
  documento na bancada com `?tela=bancada-crm` (testes/bancada-documento.mjs).
