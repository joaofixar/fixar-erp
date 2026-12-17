# 0060 — Notificações próprias do framework

Data: 16/12/2026

## Contexto

O sino do shell mostrava o painel `#messageAlert` do Hardness. Esse painel lê um cache APC
que uma rotina agendada do Hardness enche, e essa rotina não roda no nosso servidor, então o
painel vivia vazio. Mesmo assim cada aba fazia cerca de 13 requisições por minuto
(`verificaEmpresaAtual` a cada 10 s, `montarNotificacoes` duas vezes a cada 20 s, chat a cada
60 s; `frontend/src/sistema/partida.ts`).

O vendedor precisa saber quando um orçamento ou pedido foi aprovado ou negado, quando o crédito
foi liberado ou negado, e quando entrou estoque para um pedido que esperava, para liberar para a
expedição. O Hardness e o framework já marcam esses momentos nos documentos:
`T003/T005_Flag_Notificacao_Liberacao` (S aprovado, N negado), `T005_Flag_Notificacao_Financeiro`
e `T005_Flag_Notificacao_Estoque = 'S'` (Estoque\Reserva e CAD002).

Plano e prints aprovados pelo Jhon: https://claude.ai/artifact/PQnCjtv3nHE6ABTTccCS4C.

## Decisão

- Três tabelas próprias, em utf8mb4 (`infra/banco/notificacoes.sql`, aplicadas na subida do db,
  e `Fx\Dominio\Notificacoes\Estrutura`, que as cria se o deploy trocar só o web):
  `fx_notificacao` (a caixa de cada pessoa, por empresa), `fx_notificacao_preferencia` (o que
  aparece na tela e no Windows, por tipo) e `fx_notificacao_vigia` (o relógio da vigia).
- `Caixa::enviar` grava uma notificação. Qualquer código do framework pode chamar, de preferência
  na mesma transação do fato.
- `Vigia::rodar` lê as marcas dos documentos e vira cada uma em notificação para o vendedor
  (`Vendedor_Interno`, ou quem criou), apagando a marca na mesma transação. Ninguém é avisado
  do que ele mesmo fez. Roda dentro da sonda do sino, no máximo uma vez a cada 20 s, com
  `GET_LOCK` para não rodar em dobro. A primeira passada grava tudo como lido, para o histórico
  não virar uma enxurrada de avisos. Assim não depende de rotina agendada, e o que o legado marca
  também chega.
- Estoque só avisa para pedido que ainda pode ser liberado; com todos os itens cobertos, a
  notificação diz que já pode liberar para expedição; com parte, diz quantos.
- Tela `etc/notificacoes` (sem C029: cada pessoa lê só a própria caixa): consultas `resumo`,
  `lista`, `preferencias`; comandos `lidas`, `todasLidas`, `preferencias`.
- Shell: uma sonda a cada 30 s só na aba visível; com todas escondidas, uma aba líder sonda a
  cada 60 s e repassa às outras por `BroadcastChannel`. O sino abre o painel novo (Não lidas /
  Todas, assuntos), o que é novo aparece como aviso no canto da tela e, com o sistema
  minimizado e a preferência ligada, como notificação do Windows. A troca de empresa em outra aba
  é percebida pela sonda (substitui o `verificaEmpresaAtual`).
- A notificação só abre o documento (pelo Ir para, `abrirCodigo`). A primeira versão trazia
  Gerar pedido e Liberar para expedição no próprio aviso; o Jhon (16/12) preferiu tirar: o
  vendedor clicaria sem abrir o orçamento ou o pedido, e a ação pede atenção. Ações `comando`
  já gravadas são ignoradas pelo shell.

## Consequências

- Sai do legado: `verificaEmpresaAtual` (10 s) e `montarNotificacoes` (20 s). O `#messageAlert`
  fica escondido. O chat do Hardness (60 s) também saiu: ninguém usa (Jhon, 16/12).
- Uma aba passa de ~13 para 2 requisições por minuto (só a sonda do sino); abas escondidas não sondam.
- Novas notificações entram declarando o tipo em `Tipos::LISTA` e chamando `Caixa::enviar`
  (ou uma leitura nova na vigia, para marcas do legado).
- Fica para depois: NF-e/e-mail, mensagens entre pessoas e a faixa "Entrou estoque" dentro do
  documento.

## Filas do fluxo de vendas (16/12)

O Jhon pediu que o financeiro saiba quando um pedido entra na análise de crédito, e afins.

- `Filas::sincronizar` roda na sonda do sino, por pessoa, no máximo a cada 20 s (relógio
  `fila:{usuario}:{empresa}` na `fx_notificacao_vigia`). Cada documento numa fila vira uma
  notificação para quem tem a permissão; quando o documento sai da fila (alguém tratou), a
  notificação some da caixa de todos. Não há marca no documento: a fila é a consulta da tela.
- Filas: análise de crédito (C029 39, `Credito::naFila`, sem os pedidos em Aguardar), análise de
  orçamento (18) e de pedido (99) na alçada da pessoa (`Analise::naFila`), Emitir NF (17,
  status 3) e Aguardando coleta (20, a aba da Expedição). Teto de 300 por fila.
- A primeira sincronização da pessoa grava como lido o que já estava na fila.
- O tipo com `permissao` em `Tipos::LISTA` só aparece nas preferências de quem a tem.
- A notificação abre o documento na fila pelo Ir para: ACR, AOR, APE e os códigos novos das abas
  da Expedição, EMI (Emitir NF) e COL (Aguardando coleta).
- Evento pessoal novo na vigia: pedido devolvido ao vendedor (`T005_Flag_Reenviado_Almoxarifado`
  com `_Lido = N`, posto pelo Devolver da análise de crédito e pelo Hardness); a vigia marca
  `_Lido = S`, como o legado fazia ao abrir o pedido.
