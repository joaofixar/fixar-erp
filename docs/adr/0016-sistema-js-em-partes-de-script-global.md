---
status: accepted
---

# O sistema.js fica em partes de script global, não em módulos

As fontes do `sistema.js` ficam em `frontend/src/sistema/`, uma parte por área (janelas, grade, formulário, teclado…), em TypeScript sem `import` nem `export`. O que cada parte declara no topo é global, como era no arquivo único. O `construir.mjs` emenda as partes na ordem da lista dele, só apagando os tipos, e grava `backend/publico/sistema.js`.

O motivo é quem chama. As telas do Hardness chamam o desktop pelo nome global, no HTML e no script que cada tela devolve, e leem e escrevem as variáveis dele. Dentro do próprio `sistema.js` uma função também chama a outra pelo nome global, e é por essa chamada que o shell entra na frente de `abrirJanela`, `eventosTeclado`, `fixDesktopSize` e `divIdRootAberto`.

Os tipos entram por parte. A parte começa com `// @ts-nocheck` e perde a linha quando é tipada. `estado.ts` já é conferida. As funções que o shell usa têm parâmetros com nome e tipo, e o shell lê o tipo direto da declaração: `src/hardness.d.ts` ficou só com o que não é do `sistema.js`.

## Considered Options

- Módulos ES com uma fachada que recoloca cada nome em `window`. A chamada interna deixaria de passar pela global: o shell não entraria mais na frente, e cada variável precisaria de um par de leitura e escrita em `window`.
- Tirar os tipos com o esbuild, sem empacotar. Ele reescreve o código (texto vira template, concatenação é dobrada, função em bloco vira variável), e a saída deixa de ser comparável com a origem.

## Consequences

- Nome novo no topo de uma parte é nome novo em `window`, visível para as outras partes, para o shell e para as telas.
- Função pode ficar em qualquer parte. O que roda no carregamento segue a ordem da lista em `construir.mjs`; o build falha se uma parte não está na lista ou tem `import` ou `export`.
- A parte com `// @ts-nocheck` não é conferida por dentro. O tipo que ela declara vale para quem a chama de um arquivo conferido.
- A saída tem o texto e as linhas da fonte, com espaços onde havia tipo.
- `backend/publico/sistema.js` passa a ser saída do build. O sha256 da origem do ADR 0014 mora em `construir.mjs`, e a mudança da publicação é levada às partes.
- Tirar os tipos usa `stripTypeScriptTypes`, do Node 22.13 em diante, que ainda é experimental e avisa a cada build. Só passa sintaxe que se apaga: nada de `enum` nem `namespace` (`erasableSyntaxOnly`).
- Onde o shell entra na frente continua implícito. Vira ponto de extensão explícito quando a parte for reescrita.
