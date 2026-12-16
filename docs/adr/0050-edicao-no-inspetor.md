---
status: accepted
---

# Edição no inspetor e ficha mais larga

Esta é a fase 4 da bancada (ADR 0047). Na bancada, o registro das telas que editavam numa janela por cima da lista (a edição padrão, `edicao` vazio ou `janela`) passa a abrir no inspetor da aba. Isso vale para incluir também. O formulário é o mesmo, numa coluna só, com Gravar (Ctrl+S) e Cancelar no pé. Com alteração não gravada, Cancelar ou Esc perguntam antes de descartar, como a janela já fazia. Enquanto a edição está aberta, ela toma o lugar do resumo da linha. Se a pessoa tinha fechado o inspetor, a edição o abre de novo (`Hospede::mostrarRegiao`).

`JanelaDoFormulario` passou a separar a lógica (`useFormulario`: ler, gravar, erro no campo, suja) do desenho. Assim, a janela e o inspetor (`EdicaoNoInspetor`) usam o mesmo código. Fora da bancada (o mostruário comum e a lupa), nada muda: segue a janela.

O nó das regiões ganhou `data-fx-react`, como a aba. Sem isso, o Ctrl+S do Hardness pegava a tecla antes do botão Gravar do inspetor.

A ficha (`edicao: 'ficha'`) já abria no centro, numa aba própria. O limite de largura dela subiu de 72rem para 96rem (`--container-ficha`), para aproveitar a tela larga sem esticar os campos sem fim.

## Considered Options

- Editar na própria linha da grade, para todas as telas. Isso só serve para poucos campos curtos, e a célula editável já existe para esses casos (`CelulaEditavel`).
- Manter a janela e só mostrar o resumo no inspetor. A janela cobre a lista e o inspetor, e a pessoa perde o contexto, que é o motivo da bancada.
- Tirar o limite da ficha. Numa tela de 1920 px, um campo de texto com metade da largura fica longo demais para ler.
