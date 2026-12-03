---
status: accepted
---

# A raiz separa frontend, backend e framework, e a base serve uma pasta só

O motor, as telas e as fontes do desktop moravam juntos em `framework-fx/`. O ponto de entrada web e a saída do build moravam em `src/fx/`, ao lado do Hardness. Os apoios se espalhavam por `bin/`, `docker/` e `banco/`. A raiz passa a dizer o que é produto e o que é apoio:

- `frontend/`: as fontes de tudo que o navegador recebe.
- `backend/`: as telas em `prog/` (ADR 0013) e a pasta `publico/`, que a base serve em `/fx/`.
- `framework/`: o motor, `Fx\Framework\`.
- `src/`: só o Hardness e o front controller.
- `infra/`: imagens, banco e preparo da Base local.
- `ferramentas/`: publicação do fornecedor, deofuscadores e grafo.

A base serve em `/fx/` uma pasta só, `backend/publico`, montada sobre `/var/www/html/fx`. Os ganchos que o adaptador recoloca no Hardness a cada trazer incluem `fx/area.php`, `fx/menu.php`, `fx/passo.php` e `fx/login.php` por caminho, e arquivo servido em `/fx/` tem um segmento (ADR 0014). Com a pasta no mesmo lugar dentro do contêiner, nenhum gancho e nenhuma URL mudam.

Em `backend/publico`, os PHP de entrada são fonte. Os arquivos de navegador são saída do build do `frontend/` (ADR 0015), inclusive o `tema.css` e a imagem da marca, que antes se editavam na pasta servida.

## Considered Options

- Duas pastas servidas, uma do backend e outra com a saída do frontend. Mudaria a URL dos arquivos do desktop ou os ganchos do Hardness.
- Manter `src/fx`. O `src/` seguiria misturando o que a publicação envia com o que é da Fixar.
- Renomear `prog` para `telas`. A pasta espelha a `prog/{modulo}/{tela}` do Hardness de propósito, e o namespace `Fx\Prog\` acompanha (ADR 0013).

## Consequences

- De onde cada coisa saiu:

  | Antes | Agora |
  | --- | --- |
  | `framework-fx/desktop/` | `frontend/` |
  | `src/fx/tema.css`, `src/fx/fixar-branca.png` (fonte) | `frontend/src/tema.css`, `frontend/estatico/` |
  | `framework-fx/src/`, testes do motor | `framework/src/`, `framework/testes/` |
  | `framework-fx/prog/`, testes de tela | `backend/prog/`, `backend/testes/` |
  | `src/fx/` | `backend/publico/` |
  | `docker/`, `banco/`, `bin/preparar-base.py` | `infra/docker/`, `infra/banco/`, `infra/preparar-base.py` |
  | `bin/` (o resto) | `ferramentas/` |

- No Compose, `./backend/publico` monta em `/var/www/html/fx`, por cima da montagem de `./src`. `./backend` e `./framework` montam em `/backend` e `/framework`, fora do documento servido. A pasta `src/fx/` fica vazia no disco: é o ponto de montagem.
- A imagem de produção copia `backend/publico`, `backend` e `framework` para os mesmos lugares. Antes ela não levava o motor nem as telas.
- O autoload do motor conhece só `Fx\Framework\`. As telas entram por `backend/autoload.php`, que carrega o do motor. O teste do motor usa telas de teste; o que precisa de uma tela real fica em `backend/testes/`.
- O `npm run conferir` em `frontend/` cobre também o `tema.css` e os arquivos de `frontend/estatico/`: falha se o que está em `backend/publico` não é o que o build grava.
- No grafo, o rótulo da estrutura do banco continua `banco/fotografia.sql`.
