---
status: accepted
---

# O desktop é escrito em TypeScript e a base serve a saída commitada

As fontes do desktop ficam em `framework-fx/desktop/src/`, em TypeScript com `strict`. O `construir.mjs` empacota cada entrada com o esbuild num arquivo só, de um segmento, em `src/fx/` (ADR 0014), sem minificar, e gera no mesmo passo o `shell.css` com o Tailwind (ADR 0008). A saída entra no git, porque a imagem PHP não tem Node. O `tsc` só confere os tipos.

O shell é a primeira entrada. Ele continua na frente das globais do `sistema.js` (`abrirJanela`, `divIdRootAberto`, `fixDesktopSize`, `eventosTeclado`). O `sistema.js` sai das mesmas fontes, mas emendado em vez de empacotado (ADR 0016).

## Considered Options

- Build dentro da imagem. A imagem ganharia Node só para gerar dois arquivos, e a base deixaria de subir sem rede.
- Módulos ES servidos um a um. O `sistema.js` e as telas do Hardness contam com as globais prontas antes de rodar, e o shell passaria de um pedido para um por módulo.
- Minificar a saída. O arquivo servido deixaria de ser legível no navegador e na revisão do commit.

## Consequences

- Quem muda a fonte roda `npm run build` em `framework-fx/desktop` e commita a saída junto. `src/fx/shell.js`, `src/fx/shell.css` e `src/fx/sistema.js` não se editam à mão.
- `testes/desktop-sai-das-fontes.sh` falha quando a fonte não passa nos tipos ou quando a saída no repositório não é a que o build produz. Ele precisa de Node e de `npm ci` em `framework-fx/desktop`.
- O Tailwind lê as classes do `shell.js` gerado. Classe montada por concatenação não entra no CSS.
- Os testes do shell em `testes/*.mjs` rodam sobre o `src/fx/shell.js` gerado.
- Os tipos do jQuery são os da versão atual, e a página roda a 1.8.3 (ADR 0017). O tipo aceita chamada que a 1.8.3 não tem, como `.finish`. Vale até o jQuery chegar à versão dos tipos.
