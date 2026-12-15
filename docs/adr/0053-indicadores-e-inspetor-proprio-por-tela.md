# 0053 — Indicadores e inspetor próprios por tela (modelo F)

Data: 15/12/2026

## Contexto

O modelo F (bancada) mostra, em cada lista, uma faixa de indicadores com quantidade e soma
(Vencidos · 23 / 58.230,75), um inspetor em seções (TÍTULO, SALDO, CLIENTE) e um painel inferior
com tabelas do registro (MOVIMENTOS). O padrão da ADR 0049 (cabeçalho do formulário e filhas)
não dá isso: são números que só o servidor calcula.

## Decisão

- `Base::indicadores(Contexto, aba)` devolve as células da faixa (`rotulo`, `quantidade`, `soma`,
  `tom`, `aba`). A lista manda `indicadores` no JSON quando há; com eles, a contagem por status
  (contarPor) não aparece. O clique leva à fila `aba`; sem `aba` a célula só informa.
- `Base::inspetor` pode devolver `secoes` (título e linhas rótulo/valor, com `tom` e `destaque`)
  e `tabelas` (id, título, colunas, linhas já formatadas). As seções tomam o lugar das células da
  linha; cada tabela vira uma aba do painel, antes das listas filhas.
- Receber e Pagar usam `Receber\Indicadores` (uma consulta, no recorte da grade, com a carteira
  do vendedor) e `Receber\Inspecao` (a partir de `Titulos::janela`). MOVIMENTOS é a conta corrente
  do título com saldo corrido; a diferença sem lançamento (a T019 da produção veio vazia) fecha
  numa última linha.

## Consequências

- Cada tela do modelo ganha seus números sem mexer no framework de novo.
- O inspetor com seções faz uma consulta a mais por linha focada (a janela do título inteira);
  é leve no receber e no pagar e fica sob a mesma conferência de acesso da ADR 0049.
