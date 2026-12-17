---
status: accepted
---

# A saída do desktop sai do git e é gerada na imagem e na subida local

Substitui a ADR 0015 no ponto da saída commitada. O que a base serve em `/fx/` e sai do `npm run build` em `frontend/` (`shell.js`, `telas.js` e os pedaços `telas-*.js`, `porta.js`, os CSS, `sistema.js`, `jquery.js`, `tema.css` e a cópia de `frontend/estatico/`) não entra mais no git. Os `.php` e o `notas.json` de `backend/publico/` continuam versionados.

- Produção: o `infra/docker/php/Dockerfile.prod` tem um estágio `node:22-slim` que roda `npm ci` e o `construir.mjs`; a imagem final copia só a saída para `/var/www/html/fx`. A imagem final segue sem Node.
- Base local: o `./subir` (e o `run.ps1`) roda o mesmo build num contêiner Node antes de subir, com `frontend/construir-no-conteiner.sh`. As dependências ficam no volume `fixar-erp-desktop-modulos`, com binários do Linux, sem tocar no `frontend/node_modules` do Windows.
- Quem mexe no frontend continua rodando `npm run build` em `frontend/` para ver a mudança na base, sem commitar a saída.
- CI: `npm run conferir` passa a ser tipos e build sem erro.

## Por quê

A saída é minificada desde o PR #55 e o `telas.js` muda a cada tela nova. Duas PRs que mexem no frontend sempre conflitavam nesses arquivos, e um conflito em arquivo minificado não se resolve à mão: era preciso refazer o build depois do merge. O GitHub não usa driver de merge personalizado, então `.gitattributes` não resolveria.

## Considered Options

- Manter a saída no git e refazer o build a cada conflito. É o que doía.
- Uma Action que refaz o build no master depois do merge. O conflito acontece antes, na PR.

## Consequences

- O deploy precisa de rede para o `npm ci` no build da imagem (o Coolify já baixa do Composer).
- A primeira subida local baixa o `node:22-slim` e as dependências; as seguintes só refazem o build.
- O que a ADR 0015 dizia sobre os testes de `testes/*.mjs` e `testes/desktop-*.sh` vale depois de um build: eles leem `backend/publico/` gerado.
