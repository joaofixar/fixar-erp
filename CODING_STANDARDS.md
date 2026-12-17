# Padrões do repositório

Prosa de pessoas em português. Identificadores que os skills casam ficam em inglês: caminhos (`GLOSSARY.md`, `docs/adr/`, `.scratch/`), rótulos de triagem, as linhas `Status:`, `Type:` e `Blocked by:`, e o título `## Wayfinding operations` em `docs/agents/issue-tracker.md`.

## Commits

[Conventional Commits](https://www.conventionalcommits.org/pt-br/): um assunto que diz o efeito, um corpo só quando o porquê não cabe no assunto.

```
<tipo>(<escopo>): <descrição no imperativo, em português>

<corpo opcional, em português: por que esta mudança existe>

<rodapé opcional>
```

O escopo é opcional. Sem ponto final no assunto. Tipos usados aqui: `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, `revert`. Mudança incompatível: `feat!:` ou o rodapé `BREAKING CHANGE:`.

```
feat(estoque): registra a entrada de mercadoria

O saldo precisa nascer de um movimento, senão a primeira versão não fecha inventário.
```

```
fix(nfe): recalcula o total quando o desconto muda
docs(agents): traduz o rastreador local para português
```

## Idioma

Comentários no código, docs, specs, tickets, glossário e ADRs em português.

O corpo do comentário ou do ticket é português. O que permanece em inglês é token de máquina ou nome já estabelecido no skill: `Status: ready-for-agent`, `Type: research`, os títulos `## Comments` e `## Answer` dentro do ticket, e as seções do mapa do `/wayfinder` (`Destination`, `Notes`, `Decisions so far`, `Not yet specified`, `Out of scope`).

## Frontend

O desktop do FX ERP é ferramenta de quem opera o dia inteiro. Cinco regras decidem a escolha de tela, de componente e de interação em `frontend/`. A revisão de uma mudança no desktop confere cada uma.

**Velocidade operacional**

- A tarefa inteira se faz pelo teclado: abrir a tela, filtrar, andar na grade, incluir, gravar e voltar.
- Ao abrir, o foco cai no primeiro campo útil. Ao fechar, volta para onde estava.
- A resposta ao comando aparece na hora. A espera pelo servidor mostra o estado no lugar da ação e deixa o resto da tela livre.
- Confirmação fica para a ação que não se desfaz.

**Densidade de informação**

- A tela mostra o máximo de linhas e campos que se lê sem esforço.
- Fonte, altura de campo e altura de linha vêm do passo de densidade (12, 13 ou 14), em `body[data-fx-passo]`.
- O espaço em branco separa grupos.
- Número alinha à direita, com as casas alinhadas.

**Consistência**

- A mesma função tem o mesmo nome, o mesmo ícone, o mesmo lugar e o mesmo atalho em toda tela.
- A tela se monta com os componentes do desktop. Padrão que se repete vira componente na biblioteca, e a tela passa a usá-lo.
- Grade, formulário, abas e mensagens se comportam igual em todas as telas.

**Descoberta fácil das funções**

- Toda função da tela está visível, ou a um passo: na barra de ações, no menu de contexto ou na paleta (Ctrl+K).
- O atalho aparece ao lado do rótulo da ação.
- Ação indisponível continua visível, desabilitada, e diz o motivo.

**Baixo custo cognitivo**

- Cada tela tem uma ação principal evidente.
- O rótulo usa o termo do `GLOSSARY.md`.
- O erro aparece no campo, diz o que corrigir e preserva o que foi digitado.
- A cor carrega significado: status, erro, seleção e acento. O cromado fica quieto (ADR 0010).

### Design tokens e identidade

O desktop tem uma identidade só, o vocabulário Papéis (ADR 0010), e ela mora nos design tokens.

- Cor, tipo, raio, sombra e espaçamento saem do `@theme` em `frontend/src/tokens.css` (ADR 0009). A densidade sai de `body[data-fx-passo]` em `frontend/src/tema.css`.
- Componente e tela leem o token. Hex, tamanho de fonte ou sombra escritos no lugar são defeito de revisão.
- A classe `tw:` é a forma canônica que o serviço do Tailwind sugere (`suggestCanonicalClasses`). Valor arbitrário só quando essa forma não existe. A regra do editor está em `.cursor/rules/classes-tailwind.mdc`.
- Token novo entra no `@theme` com nome de papel (`--color-danger`), e a aparência fica no valor.

### Visual da bancada (modelo F)

Toda tela, janela, painel e aviso do desktop segue o visual da bancada, o modelo F que o Jhon escolheu (ADRs 0047, 0052 a 0057). Coisa nova não inventa outro visual, nem quando está fora das telas (shell, sino, avisos, janelas avulsas). A referência viva são as telas de lista e o documento do crm no mostruário (`?tela=bancada-crm`), e o painel do sino (`shell/bancada/Notificacoes.tsx`) para regiões do shell.

- Cara de sistema, não de SaaS: plano, de ponta a ponta, sem cartões flutuando, sem pílulas e sem cantos muito arredondados (`rounded-sm` nos controles, `rounded-md` no máximo em janela e aviso). Separação por linha de 1 px (`border-line`, `border-divisa`, `border-grid-line`), não por espaço vazio nem por sombra.
- Região (árvore, inspetor, painel, sino) abre com o rótulo em caixa alta pequena (`ROTULO_DA_REGIAO`, `text-cromado-rotulo`, `uppercase`, `tracking-wide`, `text-muted`) e ícones de 20 px à direita.
- Abas são planas, com sublinhado de acento na escolhida (`Abas plana`; `maiusculas` no painel e em região). Nada de controle segmentado nem de botões em pílula para trocar de vista.
- Ações: na aba, a barra de comandos (`Botao` `comando`/`comandoPrimario`/`comandoPerigo`); em janela e formulário, o `Botao` comum. Filtro aplicado e escolha rápida usam chip reto (`h-[22px]`, `rounded-sm`, borda `line`).
- Texto no tamanho dos tokens: `text-cromado` (13 px) no corpo, `text-cromado-rotulo` (11 px) em rótulo, detalhe, hora e código; `text-cromado-titulo` só em título de janela. Linhas densas (`py-1.5`), números com `tabular-nums`.
- Estado por cor de papel, sem fundo colorido grande: ícone ou texto em `success`/`danger`/`accent`/`atencao`; não lido ou selecionado com a barra de 2 px de `accent` à esquerda e fundo `accent-soft` leve.
- Documento se mostra pelo código de transação (`VEN 174688`, `PED 595236`) em fonte mono, e clicar nele abre pelo Ir para.
- Tudo o que vai para o `body` (portal) entra nas listas de base do `frontend/src/entrada.css`, senão volta o botão nativo do navegador.
- Funciona no claro e no escuro: só tokens, nada de cor escrita. Mudança visual leva print dos dois temas.

### Componentes do desktop

Tela nova é React com o UI SDK, em `frontend/src/desktop/` (ADR 0019).

- A tela se monta com o que `frontend/src/desktop/index.ts` exporta. Lista com formulário usa `TelaDeLista` e entrega uma `Fonte` (`tela/contrato.ts`).
- O componente pinta as partes do UI SDK com classes `tw:` que leem os tokens. Tamanho que acompanha a densidade usa `tw:text-passo`, `tw:h-campo`, `tw:p-(--fx-celula)`, `tw:p-(--fx-cabeca)` e `tw:h-(--fx-aba)`.
- O atalho de uma ação é a prop `atalho` do `Botao`, com as teclas de `ATALHOS` (`atalhos.ts`). Função nova que se repete entre telas ganha uma linha nessa tabela.

  | Função | Teclas |
  | --- | --- |
  | Incluir | Alt+I |
  | Ir para o filtro | F3 |
  | Atualizar | Alt+F5 |
  | Gravar | Ctrl+S |
  | CSV | Alt+Shift+C |
  | PDF | Alt+Shift+P |
  | Enviar por e-mail | Alt+Shift+E |
  | Enviar (na janela do e-mail) | Ctrl+Enter |

- Ação indisponível é `Botao disabled motivo="…"`.
- Botão com rótulo não leva ícone. O ícone fica para o estado (aviso, erro, confirmação) e para o controle sem rótulo, com o nome da tabela de `icones.tsx`. Ícone importado direto do `lucide-react` numa tela é defeito de revisão.
- O campo com formato usa a máscara do tipo (`MASCARAS`, em `mascaras.ts`). Lista com mais de 30 opções, ou que depende de outro campo, é `Procura`.
- Cadastro com muito campo edita em `Ficha`, numa aba própria, com um formulário só dividido em seções. Tela pequena edita em janela (ADR 0020).
- Na lista as ações ficam na `Barra`, em cima à esquerda, com a principal primeiro. Na ficha ficam no cabeçalho, à direita, com o Gravar por último. O conteúdo da ficha fica na coluna `tw:max-w-ficha`, um cartão por assunto.
- A tela fala com o servidor por uma `Fonte`. A de verdade é `fonteHttp(rota)`; a resposta passa pelos esquemas de `tela/contrato.ts`. Campo novo no contrato entra no esquema e no `Fx\Framework\Json\Desenho`.
- Componente novo ou alterado aparece no mostruário (`frontend/mostruario/`), em cada estado, e se confere nos três passos com `npm run mostruario`.
- Mudança em componente roda `node --test testes/tela-de-lista-anda-pelo-teclado.mjs`. Mudança em `desktop.css`, no shell ou na versão do UI SDK roda também `node --test testes/tela-em-react-convive-com-o-hardness.mjs`, com a Base local no ar.
- Mudança em PHP (`framework/`, `backend/` ou `ferramentas/`) roda `php ferramentas/testes/todos.php`: os testes PHP, cada um no próprio processo, com a lista do que falhou. Trechos do caminho filtram (`php ferramentas/testes/todos.php cfop xml`).
- Mudança na ficha, no contrato ou em `backend/prog/cad/d024/` roda `php backend/testes/clientes-e-fornecedores.php` e, com a Base local no ar, `node --test testes/clientes-e-fornecedores-no-desktop.mjs`. O segundo grava na Base local e apaga o que criou.
- Teste de navegador carrega o Playwright e o jsdom por `testes/apoio/dependencias.mjs`, na versão do `frontend/package-lock.json`.

## SQL

- SQL novo que leva um valor de fora (do pedido, de um arquivo ou de outra tabela) usa `?`, com os valores separados: `$banco->consultar('... WHERE D024_Id = ? AND D024_Nome LIKE ?', array($id, $nome))`, e o mesmo em `executar`. O banco recebe o valor à parte do comando, então não há escape a esquecer. `null` vira `NULL`. O `LIMIT` não aceita `?`: ali vai um `(int)`.
- Nome de tabela ou de coluna não cabe em `?`: só entra o que a própria tela declara, nunca o que veio no pedido.
- O SQL que se monta em pedaços (o filtro da grade, o `SET` da gravação, os passos das `Regras`) continua com `Literal::texto`, ou com o id conferido por `ctype_digit` antes de entrar. Não juntar no SQL um valor de fora sem um dos dois.
- No teste, o `BancoFalso` guarda o SQL com os valores já postos: o `ultima()` e o `quando()` leem o comando final, como antes.

## sistema-legado/

`sistema-legado/` é referência local, igual na máquina de cada dev, e fica de fora do git de propósito. Ler um arquivo de lá para entender o comportamento atual.

Gravar, renomear, apagar ou formatar qualquer arquivo sob `sistema-legado/` está fora do trabalho deste repositório. Comportamento que o sistema novo precise herdar se reimplementa fora dessa pasta; o ticket ou o comentário cita o arquivo de origem.

## Contêineres

O runtime de contêiner deste projeto é o [Kiri](https://docs.runkiri.com/how-it-works/). É um engine em Rust que fala a Docker Engine API: `docker`, `docker compose` e `buildx` seguem iguais. Imagens, Dockerfiles e Compose não mudam de formato.

Não introduzir Docker Desktop como engine do projeto. Os comandos do dia a dia continuam os do Docker, apontados para o Kiri.

Onde o engine mora:

- **Windows** (beta): dentro do WSL2. O CLI fala com `npipe:////./pipe/kiri`.
- **macOS**: um contexto `kiri` e o socket `~/.kiri/run/docker.sock`. Nomes locais no formato `web.kiri.localhost`.
- **Linux**: sem VM; o agent roda no kernel do host.

```
docker run -d --name web -p 8080:80 nginx
docker compose up
```
