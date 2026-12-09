---
status: accepted
---

# O arranjo da grade fica no usuário

A pessoa escolhe a ordem das linhas, a ordem das colunas e as colunas escondidas de uma lista. Quem troca para o usuário dela, ou abre a mesma conta em outro computador, vê a mesma grade. A densidade fica no navegador. O arranjo acompanha o usuário, em qualquer empresa.

O arranjo é uma linha por usuário e por lista, na Base local, em tabela do sistema novo, no mesmo caminho das faixas de pagamento (ADR 0021). A lista principal, cada aba e cada lista filha têm a sua. A lista já vem com o arranjo. Cada mudança grava à parte. Sem linha, vale o padrão da tela. Quem está na sessão grava, e a troca de usuário grava na conta que entrou.

## Considered Options

- Guardar no navegador, como a densidade, com ou sem Zustand. A troca de usuário noutro computador abre a grade padrão.
- Guardar em arquivo no `dados_usuarios`, como o Hardness. O filtro lembrado em arquivo já saiu (ADR 0022).
- Guardar num campo do C007. A densidade cabe lá porque é um valor por usuário. O arranjo é um por lista.

## Consequences

- A ordem das linhas é uma coluna só. O terceiro clique, que devolve o padrão da tela, está na ADR 0029. O CSV dessa lista sai com as colunas visíveis, na ordem da pessoa e na ordem das linhas dela.
- A coluna que a pessoa esconde continua na resposta. A que a tela declara oculta não vem. A última coluna visível permanece. Esconder a coluna que ordena as linhas não tira essa ordem.
- Coluna que saiu da tela sai do arranjo. Coluna nova entra no fim, visível. A largura e a coluna congelada entram no arranjo pela ADR 0029.
- A grade desenhada na mão, como a do CRM e a da auditoria, não grava arranjo.

## Depois

A grade seguinte, fora deste arranjo:

- O botão de CSV no desktop. O endpoint desta decisão já sai com o arranjo.
- Desenhar a lista filha na ficha. O arranjo dela já é por rota.
- A ordem das linhas com mais de uma coluna.
- O arranjo na grade do CRM e na da auditoria, no dia em que elas forem lista do servidor.
