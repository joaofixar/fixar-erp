## Regras de negócio (Graphify)

Para achar uma regra de negócio no Hardness, consulte primeiro o grafo pelo MCP `graphify` (servido a partir de `graphify-out/graph.json`). Depois confirme no arquivo em `src/hardness3` e cite `arquivo:linha`. Não invente coluna, tabela, rotina nem regra. Se o grafo e o código não disserem, pergunte.

Se `graphify-out/graph.json` não existir, gere localmente com `ferramentas/grafo` (`graphifyy==0.9.118` e `GRAPHIFY_BACKEND=none`). Não faça commit da saída.

## Estrutura

- `frontend/`: fontes do desktop. `npm run build` grava em `backend/publico/`. A saída não entra no git (ADR 0066): a imagem de produção e o `./subir` geram.
- `backend/`: telas em `prog/{modulo}/{tela}/` e `publico/`, servida em `/fx/`.
- `framework/`: o motor, `Fx\Framework\`.
- `src/hardness3/`: o Hardness.
- `infra/`: imagens, banco e preparo da Base local.
- `ferramentas/`: publicação do fornecedor, deofuscadores, grafo e o gerador de tela (`ferramentas/tela`).

O porquê e o de/para: `docs/adr/0018-raiz-separa-frontend-backend-e-framework.md`.

## Agent skills

As skills do Matt Pocock (`mattpocock/skills`) ficam em `.agents/skills/` (instaladas pelo `skills-lock.json`) e numa cópia em `.claude/skills/`, que é a pasta que o Claude Code lê, inclusive nas threads na nuvem do projeto. Ao atualizar as skills, copie `.agents/skills/` por cima de `.claude/skills/`.

### Issue tracker

Tickets locais em markdown, um diretório por assunto em `.scratch/<assunto>/`. Cada dev fica com os seus; o git ignora a pasta inteira. Ver `docs/agents/issue-tracker.md`.

### Triage labels

Cinco papéis, cada rótulo igual ao nome: `needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`. Ver `docs/agents/triage-labels.md`.

### Domain docs

Contexto único: um `GLOSSARY.md` e `docs/adr/` na raiz. Ver `docs/agents/domain.md`.

## Produção

Não há homologação que copie a produção. A produção é só para consulta, com o usuário readonly. Nenhuma escrita, migração, limpeza ou correção de dado roda na produção. O que precisa mudar no dado muda na Base local, na carga ou na importação.

## Convenções

Padrões do repositório em `CODING_STANDARDS.md`.

- Commits: Conventional Commits, descrição em português.
- Idioma: comentários e documentação em português.
- Contêineres: Kiri; os comandos continuam `docker` e `docker compose`.
- Frontend: velocidade operacional, densidade de informação, consistência, descoberta fácil das funções e baixo custo cognitivo; o visual sai dos design tokens.
- Visual: toda tela, janela, painel ou aviso novo segue o visual da bancada (modelo F, ADRs 0052 a 0057): plano, denso, abas planas, rótulos de região em caixa alta, chips retos, nada de cara de SaaS. As regras estão em `CODING_STANDARDS.md`, seção "Visual da bancada".
- `sistema-legado/`: só leitura, referência local, fora do git.
- `referencia/`: só leitura, referência não ofuscada dos arquivos de framework do legado.
