---
status: accepted
---

# O desktop é escrito em TypeScript e a base serve a saída commitada

As fontes do desktop ficam em `framework-fx/desktop/src/`, em TypeScript com `strict`. O `construir.mjs` empacota cada entrada com o esbuild num arquivo só, de um segmento, em `src/fx/` (ADR 0014), sem minificar, e gera no mesmo passo o `shell.css` com o Tailwind (ADR 0008). A saída entra no git, porque a imagem PHP não tem Node. O `tsc` só confere os tipos.

O shell é a primeira entrada. Ele continua na frente das globais do Hardness (`abrirJanela`, `divIdRootAberto`, `fixDesktopSize`, `eventosTeclado`), agora declaradas num lugar só, `src/hardness.d.ts`. Quando o `sistema.js` virar módulo, o shell passa a importar o que hoje embrulha.

## Considered Options

- Build dentro da imagem. A imagem ganharia Node só para gerar dois arquivos, e a base deixaria de subir sem rede.
- Módulos ES servidos um a um. O `sistema.js` e as telas do Hardness contam com as globais prontas antes de rodar, e o shell passaria de um pedido para um por módulo.
- Minificar a saída. O arquivo servido deixaria de ser legível no navegador e na revisão do commit.

## Consequences

- Quem muda a fonte roda `npm run build` em `framework-fx/desktop` e commita a saída junto. `src/fx/shell.js` e `src/fx/shell.css` não se editam à mão.
- `testes/desktop-sai-das-fontes.sh` falha quando a fonte não passa nos tipos ou quando a saída no repositório não é a que o build produz. Ele precisa de Node e de `npm ci` em `framework-fx/desktop`.
- O Tailwind lê as classes do `shell.js` gerado. Classe montada por concatenação não entra no CSS.
- Os testes do shell em `testes/*.mjs` rodam sobre o `src/fx/shell.js` gerado.
- Os tipos do jQuery são os da versão atual, e a página roda a 1.6.2. O tipo aceita chamada que a 1.6.2 não tem, como `.on`. Vale até o jQuery subir.
