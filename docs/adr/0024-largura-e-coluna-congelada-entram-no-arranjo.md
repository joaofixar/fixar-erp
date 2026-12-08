---
status: accepted
---

# Largura e coluna congelada entram no arranjo

A ADR 0023 deixou a largura da coluna e a coluna congelada de fora, e a ordem das linhas só alternava crescente e decrescente. A largura que a pessoa define, uma coluna congelada à esquerda e a volta da ordem ao padrão da tela passam a fazer parte do arranjo: no usuário, em qualquer empresa, por lista. A densidade segue no navegador, porque é um passo do desktop inteiro.

## Considered Options

- Largura e coluna congelada no navegador, como a densidade. Noutro computador a grade voltava ao tamanho da tela, o mesmo motivo que tirou o arranjo do navegador.
- Manter só crescente e decrescente. O ícone nunca dizia que a ordem tinha voltado ao padrão da tela.

## Consequences

- O ícone de ordenação aparece quando o arranjo tem ordem. O terceiro clique na mesma coluna apaga essa ordem, a lista volta à ordem da tela e o ícone some. A ordem segue uma coluna só. O primeiro clique grava a crescente e mostra o ícone, mesmo que as linhas já estivessem nessa ordem pela tela: a resposta não traz o padrão da tela separado da ordem em uso.
- Restaurar apaga também a largura e a coluna congelada. Coluna que saiu da tela leva a largura e o congelamento. Coluna nova entra sem largura de usuário e sem congelar.
- Congelar não muda a ordem das colunas. A coluna é desenhada na esquerda e não rola na horizontal. Descongelar devolve o desenho ao lugar da ordem. Congelar outra substitui. Esconder a congelada, quando ela não é a última visível, mantém o congelamento para a hora em que voltar. Enquanto presa, ela não entra no arraste nem no mover.
- A largura gravada é só a da coluna que a pessoa ajustou. As outras seguem o tamanho da tela. O duplo clique na borda da coluna devolve o tamanho da tela dela.
- A coluna de marcar continua fora do arranjo, à esquerda da coluna congelada.
- A grade do CRM e a da auditoria continuam sem gravar arranjo.
