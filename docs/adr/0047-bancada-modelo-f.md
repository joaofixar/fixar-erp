---
status: accepted
---

# O desktop vira bancada (modelo F)

A revisão visual de 15/12/2026 terminou com a escolha do modelo F, a bancada. Ele tem um topo com o campo de ir para, um trilho de ícones, a árvore de telas, as abas, o centro, o inspetor à direita, o painel inferior e a barra de status. O plano completo tem seis fases e fica no documento "Plano de refatoração do frontend para o modelo F (Bancada)".

Esta ADR registra a fundação, que é a fase 1. O `AppShell.tsx` sai e entra `frontend/src/shell/bancada/`, com um arquivo por região: Topo, Trilho, Arvore, Abas, Regioes, Status. Os flutuantes, a paleta, a pergunta e a janela do usuário vêm com ela, sem mudar o que fazem. O estado, os ganchos e a ponte com o Hardness (ADR 0034) seguem como estavam.

O inspetor e o painel inferior são regiões do shell, e não da tela. Uma tela as pede pelo hóspede, com `regiao("inspetor" | "painel")`, e recebe um nó só dela para desenhar. A região só aparece na aba cuja tela a pediu. A aba do Hardness nunca pede, e por isso fica com a área toda, como antes. A tela também escreve na barra de status com `status(texto)`, por exemplo para mostrar a soma da seleção. O centro continua sendo o `#fx-area`. Quando a área muda de tamanho, a bancada dispara o `resize` que o legado já usa para reposicionar as janelas dele.

O tema padrão passa a ser o claro. Junto dele entra a cor de destaque, `data-fx-acento` no `<html>`: azul (padrão), rosa, violeta, petróleo e grafite. Cada uma tem um bloco de variáveis em `tokens.css`, nos temas claro e escuro. O destaque troca só o acento (botão principal, seleção, aba ativa, barra de status). As cores de papel, como perigo, sucesso e atenção, não mudam.

A transição é sem chave por usuário. Hoje só três pessoas usam o desktop novo, então cada fase vai para todos.

## Considered Options

- Inspetor e painel dentro de cada tela, cada uma com seu `Resizable`. Cada tela repetiria a divisa, a medida e o atalho, e a posição mudaria de uma tela para outra.
- O `Resizable` do UI SDK para as divisas. Ele guarda o tamanho em porcentagem e reparte a diferença quando a janela muda. Na bancada, árvore, inspetor e painel ficam com a medida em pixels que a pessoa escolheu e só o centro estica. Por isso a divisa é um `separator` próprio, com teclado (setas, Home, End) e duplo clique para voltar ao padrão.
- Manter o shell de hoje como padrão e ligar a bancada por usuário até a fase 6. O dono escolheu virar todo mundo.

## Consequences

- Teclado do shell: F6 e Ctrl K abrem a pesquisa, Ctrl B recolhe a árvore. Ctrl I e Ctrl J escondem e mostram o inspetor e o painel, mas só na aba que os tem. Fora dela, a tecla segue para a página.
- A largura da árvore e do inspetor, a altura do painel e o que está aberto ficam no localStorage deste navegador. O arranjo por usuário e por tela (ADR 0028) entra na fase 3.
- O campo de ir para abre a paleta por enquanto. O código de transação (`VEN 174688`) e a rota `ir/` entram na fase 2.
- O caminho da aba (módulo › tela) volta ao topo, ao lado da empresa.
- A barra de status mostra só a data. Um relógio seria um timer vivo na página inteira.
