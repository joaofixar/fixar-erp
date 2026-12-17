---
status: superseded by 0066
---

# O desktop é escrito em TypeScript e a base serve a saída commitada

As fontes do desktop ficam em `frontend/src/`, em TypeScript com `strict`. O `construir.mjs` empacota cada entrada com o esbuild num arquivo só, de um segmento, em `backend/publico/` (ADR 0014 e ADR 0018), sem minificar, e gera no mesmo passo o `shell.css` com o Tailwind (ADR 0008). A saída entra no git, porque a imagem PHP não tem Node. O `tsc` só confere os tipos.

O shell é a primeira entrada. Ele continua na frente das globais do `sistema.js` (`abrirJanela`, `divIdRootAberto`, `fixDesktopSize`, `eventosTeclado`). O `sistema.js` sai das mesmas fontes, mas emendado em vez de empacotado (ADR 0016).

## Considered Options

- Build dentro da imagem. A imagem ganharia Node só para gerar dois arquivos, e a base deixaria de subir sem rede.
- Módulos ES servidos um a um. O `sistema.js` e as telas do Hardness contam com as globais prontas antes de rodar, e o shell passaria de um pedido para um por módulo.
- Minificar a saída. O arquivo servido deixaria de ser legível no navegador e na revisão do commit.

## Consequences

- Quem muda a fonte roda `npm run build` em `frontend` e commita a saída junto. `backend/publico/shell.js`, `backend/publico/shell.css` e `backend/publico/sistema.js` não se editam à mão.
- `testes/desktop-sai-das-fontes.sh` falha quando a fonte não passa nos tipos ou quando a saída no repositório não é a que o build produz. Ele precisa de Node e de `npm ci` em `frontend`.
- O Tailwind lê as classes do `shell.js` gerado. Classe montada por concatenação não entra no CSS.
- Os testes do shell em `testes/*.mjs` rodam sobre o `backend/publico/shell.js` gerado.
- Os tipos do jQuery são os da versão atual, e a página roda a 1.8.3 (ADR 0017). O tipo aceita chamada que a 1.8.3 não tem, como `.finish`. Vale até o jQuery chegar à versão dos tipos.
