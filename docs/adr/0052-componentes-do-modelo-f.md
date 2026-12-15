---
status: accepted
---

# Componentes no desenho do modelo F

Jhon viu as fases 2 a 5 e respondeu: "não gostei muito do que estou vendo". A estrutura da bancada estava lá, mas os componentes eram os de antes: cartões arredondados, fileira de botões com borda, filtro sempre aberto e grade com margem. Ele pediu para seguir exatamente o modelo F, mesmo que isso reescreva grade, filtros, formulários e fichas. Este ADR é o primeiro passo: a camada de componentes. Todas as telas que a usam mudam juntas.

- **Barra de comandos** (`Barra`, variantes `comando`, `comandoPrimario` e `comandoPerigo` do `Botao`): uma faixa plana no topo da aba, com ícone, nome e atalho. O ícone do comando da tela sai do nome ou do rótulo (`iconeDoComando`). Isso abre uma exceção à regra "botão com rótulo não leva ícone", só na barra de comandos.
- **Grade plana**: vai de ponta a ponta, sem cartão nem cantos arredondados, com linhas verticais e cabeçalho com texto escuro.
- **Faixa de indicadores**: a contagem por status deixou de ser uma fileira de pílulas e virou células lado a lado, com rótulo pequeno e número grande pintado pelo tom. Quando a tela manda `soma` (já formatada), o número grande é o valor, e a quantidade vai para o rótulo ("Vencidos · 23").
- **Filtro recolhido**: na bancada, o filtro fica atrás do comando Filtro (F3). Ele aparece sozinho quando a lista pede filtro ou já está filtrada. A tela abre com o foco na grade. Fora da bancada (o mostruário comum e a lupa), o filtro segue à mostra.
- **Inspetor em seções**: título pequeno em maiúsculas (lista · chave), nome em negrito e valores alinhados à direita. A tela pode mandar `secoes` na rota do inspetor: uma seção tem título e linhas com `tom` (que pinta o valor) e `destaque` (a linha de total, como Saldo). As seções tomam o lugar das células da linha.
- **Formulário com o rótulo ao lado** (`Campo aoLado`): rótulo à direita numa coluna de 7,5rem, e controle ao lado. A edição no inspetor usa esse formulário e mostra o selo "alterada".
- **Abas planas** (`Abas plana`, `maiusculas`): a faixa de abas da lista e o painel inferior vão de ponta a ponta, sem folga, e as do painel ficam em maiúsculas.

Os próximos passos ficam em ADRs próprios: os indicadores, o inspetor e o painel de cada tela (no servidor), o documento do orçamento e do pedido, e o shell.
