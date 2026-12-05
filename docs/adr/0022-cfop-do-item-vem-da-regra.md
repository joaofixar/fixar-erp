---
status: accepted
---

# O CFOP do item vem da regra e não se edita

A janela de orçamento e pedido tinha um CFOP digitado no cabeçalho e copiado para o item. Sem produto, `retornaCFOP` devolve 0. Com produto e nenhuma regra válida, devolve falso: a atribuição ao CFOP do cliente é sobrescrita em seguida. Gerar pedido já recusa item sem CFOP.

O CFOP sai do cabeçalho. Cada item recebe o retorno de `retornaCFOP` com o cliente e o produto, e a grade mostra o código só leitura. Trocar o cliente ou o produto recalcula. Se algum item ficaria sem CFOP, a gravação não ocorre e a mensagem cita o produto.

## Considered Options

- Campo de texto no cabeçalho, copiado para o item. É o que a janela faz hoje, e sem produto a rotina devolve 0.
- Select no cabeçalho, como o Hardness. A pessoa escolhe, e o combinado é que o CFOP não é escolha dela.
- Cair no critério antigo do cabeçalho (CFOP do cliente, depois o da empresa) quando a regra não casa. Esse critério mora na troca de cliente do formulário antigo, não no cálculo do item.
