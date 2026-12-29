---
status: accepted
---

# Guardar em tabela própria os pedidos juntados num item da Quotation

As compras internacionais de emergência geram Quotation a partir do item do orçamento (T004) ou do pedido de venda (T006). A história 6 do Comex pede juntar os produtos iguais, para cotar a quantidade total. No Hardness essa junção está comentada (`est019/grid.php:1157`, `1637` e `2414`), e a T294 guarda um item de origem só (`T294_T004_Id` ou `T294_T006_Id`).

Decisão:

- O item somado guarda o primeiro pedido na T294, como o Hardness lê, e os outros em `fx_quotation_junta` (`infra/banco/quotation.sql`): `item` (T294), `tabela` (T004 ou T006) e `origem`.
- `Fx\Dominio\Comex\VinculoDaQuotation` lê os dois lugares. Com ele, o pedido juntado sai de Cotar, aparece em Cotando, e o orçamento juntado que não virou pedido segura a PO.
- O vínculo só vale enquanto o item da Quotation existe: a leitura junta a T294. Excluir o item devolve todos os pedidos para Cotar, sem apagar nada nesta tabela.
- Duplicar a Quotation copia os vínculos.

## Consequences

- O Hardness não lê a tabela: na tela antiga, o segundo pedido de um item somado continua em Cotar. As duas telas não devem gerar Quotation ao mesmo tempo.
- As listas de emergência, a geração da PO e a duplicação dependem da tabela. O banco a cria em toda subida; ao publicar, o contêiner do banco sobe antes do da aplicação.
- As linhas de itens excluídos ficam na tabela. O id da T294 não se repete, então não voltam a valer.
