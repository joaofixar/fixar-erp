# 0069 — Documento de venda: contato, código do cliente, Preço 1 e edição na célula

Data: 17/12/2026

## Contexto

O vendedor que testa o orçamento e o pedido novos (ven/crm) mandou seis pontos de feedback. O Jhon
aprovou todos no canvas https://claude.ai/artifact/No4bkzUyqEdTxRKjPKQaCz:

1. O nome do contato não saía na impressão, e faltava abrir o cliente e editar ou criar o contato
   sem sair do documento.
2. O preço do item vinha vazio ao escolher o produto.
3. O inspetor não mostrava os tributos destacados.
4. A busca do produto não mostrava estoque livre, preço e embalagem, e a grade não tinha Emb.
5. Faltava o código que o cliente usa para o produto.
6. Editar na célula da grade, sem abrir o formulário do item.

## Decisão

- **Contato no cabeçalho.** A tela nova nunca gravava T003/T005_D013_Id; agora grava. O documento
  novo, ou com o cliente trocado, nasce com o primeiro contato ativo. O contato tem de ser do
  cliente. A janela do contato grava a D013 (e a D013A, como o legado) e respeita a trava
  RegrasDoContato::TRAVA (C029 232). Consulta `contatos` e comando `contato` no crm.
- **Preço 1, sempre.** Decisão do Jhon: o item nasce com D009_Preco_1. Não há tabela de preço por
  cliente nem D160.
- **Tributos no inspetor.** Lidos do cabeçalho que o recálculo já grava (T00x_Gravar_Totalizacao_4):
  IPI, ST, ICMS, PIS e COFINS, a soma e o percentual sobre o total.
- **Código do cliente pelo campo do legado.** O Hardness já tem o "Código cliente" do item
  (T004/T006_Codigo_Substituto, que a nota copia para T008_Codigo_Substituto) e lembra por cliente e
  produto na D083 com D083_Flag_Cliente = 'S' (CAD002::definirCodigoFornecedor). O item novo nasce
  com o código lembrado, inclusive o de outra filial da mesma matriz (ven001/form_func-ajax.php:44-68).
  `Fx\Dominio\Vendas\CodigoDoCliente` faz isso, com no máximo 18 caracteres porque a T006 e a T008
  têm 18. Sai no PDF ("Seu código") e na NF-e no começo do texto adicional do item (infAdProd,
  "Cod. cliente: X"). O cProd continua sendo o nosso código, como no legado.
- **OC do cliente na grade.** A coluna OC do legado é a quantidade em compra e passa a se chamar
  "Em compra". A ordem de compra do cliente (Num. OC e Item OC, que a NF-e leva em xPed/nItemPed e
  que a Liberação exige com obrigatorioNumOCItemOC) ganha as colunas "OC cliente" e "It. OC". O
  comando novo é `ocDoItem`, e o Num. OC vai até 15 caracteres, como a Liberação confere.
- **Edição na célula.** Qtde, Desc. %, Preço venda, Cód. cli., OC cliente e It. OC editam na célula
  (Enter ou F2 abrem, Enter ou Tab gravam, Esc desiste). Qtde, desconto e preço passam pelo mesmo
  `item` (alterar) do formulário, e o recálculo de impostos, totais e parcelas vem em seguida. O
  desconto parte do preço de tabela, e o preço de venda acompanha. Código e OC do cliente não mexem
  em valor, por isso ficam editáveis também quando os itens já não podem mudar.

## Consequências

- Nenhuma tabela nova: o deploy só reconstrói o web.
- O código digitado na tela nova vale também no legado (ven001/ven002), porque o campo é o mesmo.
