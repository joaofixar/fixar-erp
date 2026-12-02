---
status: accepted
---

# O tema carrega o vocabulário Papéis

O desktop tem um vocabulário curto de cor, o mesmo no shell e no miolo. O cromado fica quieto. A cor fica no status, no erro, na seleção e no acento. O hover da grade continua o amarelo de hoje. O fundo da área é chapado.

## Considered Options

- Continuidade. Cada superfície de hoje guardaria o hex de hoje, e a sidebar nova não pintaria a grade.
- Um azul. Uma rampa azul pintaria o cromado, e o hover da grade deixaria de ser amarelo.

## Consequences

- O erro do formulário e o erro do ThemeRoller leem o mesmo token.
- O título da janela lê a cor da sidebar.
- Saem o gradiente cinza do `body` e a imagem `desktop.png`.
- Célula e aviso continuam no hex do cache.
- O passo padrão é 12. Pequeno, Médio e Grande ficam no menu do avatar.


## Emenda — 1 de dezembro de 2026

Decisão nova: o hover da grade deixa o amarelo `#FFE98C` e passa a ser `#f4f6f9`, o `--color-hover` do novo-erp. Motivo: alinhar o tema do FX ERP ao do novo-erp, já adotado no login e nos demais papéis (primária, superfície, borda, texto, raio e sombra). A frase da decisão original (“O hover da grade continua o amarelo de hoje”) e a opção considerada “Um azul” ficam como histórico.

Célula e aviso de situação (`--celula-*`, `--BGAzul`, `--BGVermelho`, `--BGVerde`, `--BGAmarelo`) continuam no hex. Pintam regra de negócio no Hardness (classe do cliente, curva ABC, situação da nota, retorno da Sefaz), não decoração do cromado.
