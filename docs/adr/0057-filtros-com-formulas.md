# 0057 — Filtros das grades com fórmulas e busca rápida

Data: 16/12/2026

## Contexto

O formulário de filtros das listas ocupava muito espaço em telas com muitos filtros (Produtos
tem 30) e só aceitava "contém". O legado (interfaceUsuario.php) aceitava fórmulas como `=`, `!`,
`>0` e `%`. Além disso, filtros cuja coluna era uma expressão (Referência, Cód. Barras e Locação
em Produtos) eram ignorados em silêncio. O Jhon escolheu a proposta C do estudo dos filtros:
busca rápida, linha de filtro sob o cabeçalho, "Mais filtros" e chips.

## Decisão

- `Grade\Filtro::clausula` interpreta o valor digitado conforme o tipo do filtro:
  - texto: `abc` contém, `abc%` começa, `%abc` termina, `=abc` igual, `!abc` não contém,
    `=` vazio, `!` preenchido; espaço vira `%`.
  - número: `>0`, `>=10`, `<5`, `10..20`, `!=3`, `=` vazio; aceita `1.234,5`.
  - data: `hoje`, `ontem`, `-7` (últimos 7 dias), `+7`, `mês`, `mês-1`, `ano`, `01/12..15/12`,
    `>01/12`; dia sem ano é do ano corrente.
  - `a;b` são alternativas (OU); com `!` na frente viram E.
  - Valor inválido não filtra nada (devolve cláusula vazia); o desktop marca o campo.
- Filtro com expressão funciona: as colunas são separadas por `,` e `[[VIRGULA]]` volta a ser vírgula.
- Busca rápida (`fx_busca`): cada palavra precisa aparecer em algum filtro marcado `rapida`
  (ou nos dois primeiros filtros de texto).
- O desenho manda, em cada filtro, a `coluna` da grade em que ele aparece (explícita ou pela
  expressão igual) e `rapida`.
- Produtos ganha os filtros Pré-cadastro e Comprar que faltavam.

- Visões: o filtro aplicado pode ser salvo com um nome (menu Visões na barra) e reaplicado com
  um clique. Ficam neste navegador, por login e por lista (`fx-visoes:{login}:{rota}|{aba}`),
  como as telas fixadas da árvore (ADR 0048). Levar para o servidor (uma tabela como a
  fx_arranjo_grade) fica para quando precisarem valer em outro computador.

## Consequências

- `LIKE` agora escapa `_` e `%` digitados; data final de intervalo vira `< fim+1` (pega o dia todo
  em colunas datetime).
- No desktop o formulário de filtros saiu. A barra da lista tem a busca rápida (F3; o "?" mostra as
  fórmulas), o comando Filtros, que abre e fecha a linha de caixas embaixo dos títulos (Ctrl+F3,
  lembrado entre visitas), e Mais filtros, com os filtros sem coluna à vista (ou da lupa). Coluna
  escondida leva a caixa dela para Mais filtros. Enter aplica; escolha aplica ao escolher; Esc
  devolve a caixa ao aplicado. Fórmula que não fecha deixa a caixa vermelha e não consulta.
- O título da coluna filtrada ganha um ponto azul; os chips descrevem a fórmula em português
  ("começa com PAR", "últimos 7 dias") e levam à caixa no clique.
