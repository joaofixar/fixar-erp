# 0057 — A ficha no modelo F e a ficha do produto

Data: 16/12/2026

## Contexto

A ficha genérica (Ficha.tsx) ficou de fora da reescrita do modelo F: cartões com borda, rótulo em
cima, coluna centrada e as ações no cabeçalho. Na ficha do produto isso ficou pior que o cadastro
do legado (cad002 form2Comum), que mostra lado a lado o formulário, os quadros de estoque, custos
e preços, e tem a aba Histórico (T001). O Jhon pediu também uma área grande para a foto do item:
parafuso e fixador se reconhecem de olho. Das três variantes mostradas, ele escolheu a A: foto e
quadros no inspetor, histórico no painel.

## Decisão

- A ficha tem a barra de comandos do modelo F (Gravar primeiro, os comandos do registro, Atualizar
  e Fechar na ponta), a linha do registro com as seções em abas à direita e, embaixo, blocos planos
  com o nome em maiúsculas e os campos com o rótulo ao lado, em duas colunas. O campo de largura 7
  ou mais (na grade de 12 que o servidor manda) ocupa a linha; a ficha estreita fica numa coluna.
- O que só se lê do registro vem do inspetor da tela (GET inspetor/{chave}/, ADR 0049/0053), o mesmo
  que a lista usa: as fotos e as seções vão para o inspetor da bancada, as tabelas para o painel.
  Depois de gravar, o inspetor lê de novo. Sem bancada, o inspetor fica numa coluna da ficha.
- O inspetor pode mandar `imagens` (url, título): a primeira aparece grande no topo, as outras em
  miniatura, e o clique amplia numa janela com as setas. As tabelas do painel podem mandar `tons`
  (a coluna cujo valor pinta a linha).
- Produto: o formulário fica só com o que grava, em blocos na ordem do legado (Identificação,
  Classificação e fiscal, Preço de venda, Embalagem e medidas, Compra e controle, Textos). Dos
  preços, só o Preço 1, com índice e ICF (a Fixar só usa o 1); preço loja, 2 a 5, IPV e IPT 2 a 5
  saíram. O inspetor traz ESTOQUE (com Pedidos e Separado pelas funções D009_Quantidade_Pedido e
  D009_Quantidade_Separado_3), CUSTOS, PREÇO e PRODUTO; o painel, Movimentações (a T001, como a aba
  Histórico do cad002, com a operação colorida), Pedidos em aberto, Orçamentos e OC.
- As fotos são as da T172 (dados_usuarios/{base}/produtos/{D001}/fotos/{T172_Id}.{ext}, servidas
  pelo nginx) que existem no disco; sem nenhuma, os links http da T144, como o cad002FotoProduto.

## Consequências

- Clientes, fornecedores e as demais fichas ganham o mesmo desenho sem mudar o servidor.
- Enviar e trocar fotos segue no legado (aba Fotos do cad002) até a ficha ganhar o comando.
