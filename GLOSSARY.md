# Fixar

ERP interno da Fixar Industrial. O ponto de partida é o Hardness, sem personalização. A operação da empresa se descreve por cima disso.

## Language

**Empresa**:
Um CNPJ que opera comercialmente neste ERP. A Fixar tem mais de uma.
_Avoid_: filial, cliente, schema

**Empresa de validação**:
A empresa em que a base abre. Não tem cliente, produto, orçamento, pedido, nota nem título.
_Avoid_: produção, cliente

**Aviso**:
Texto publicado na tela inicial. Grava mesmo sem empresa; a empresa só entra quando a tela de origem indica uma.
_Avoid_: perfil, notificação, alerta, nota

**Nota**:
Texto da Fixar sobre uma mudança do FX ERP, com data, título e texto, publicado na área de trabalho.
_Avoid_: aviso, patch note, atualização

**Alerta**:
Item não lido que o perfil pode ver no sino.
_Avoid_: aviso, notificação, mensagem

**Cliente**:
Quem compra da Fixar.
_Avoid_: empresa, fornecedor

**Fornecedor**:
Quem vende para a Fixar.
_Avoid_: cliente, empresa

**FX ERP**:
O sistema que a operação vê. Não é uma empresa do grupo.
_Avoid_: Fixar, Fixar ERP, Hardness

**Hardness**:
O produto comprado, que a Fixar altera. A base abre no comportamento dele.
_Avoid_: personalização, FX ERP

**Publicação**:
O Hardness como o vendedor o publica, na linha master do produto. Não é a base e não é a personalização.
_Avoid_: base, repositório oficial

**Base**:
O Hardness em execução na máquina da Fixar.
_Avoid_: repositório, código

**Personalização**:
Regra da Fixar gravada à parte do Hardness. Cobre orçamento, pedido, boleto, histórico de produto e a totalização que os acompanha.
_Avoid_: Hardness, empresa, cliente, app

**Faixa de pagamento**:
Intervalo de valor do documento que libera um conjunto de condições de pagamento.
_Avoid_: parcela, tabela de preço, condição de pagamento

**Condição de pagamento**:
Sequência de prazos em dias que cabe numa faixa de pagamento. Várias condições da mesma faixa são alternativas.
_Avoid_: parcela, forma de pagamento, faixa de pagamento

**Parcela**:
Prestação já gravada num documento, com número, prazo, vencimento e valor.
_Avoid_: condição de pagamento, faixa de pagamento

**Portador**:
Instrumento de recebimento de um orçamento ou pedido.
_Avoid_: forma de pagamento, condição de pagamento, parcela

**Frete**:
Contratação do transporte de um orçamento ou pedido.
_Avoid_: emitente

**App**:
Pacote publicado pela Hardness.
_Avoid_: personalização, módulo, tela

**Loja de apps**:
O catálogo de apps que a Hardness publica.
_Avoid_: Loja Apps, modo IDE

**Usuário**:
Pessoa que entra no FX ERP, identificada pelo login.
_Avoid_: perfil, empresa

**Avatar**:
A imagem do usuário no shell. Sem imagem, a inicial do login.
_Avoid_: foto, perfil

**Caixa de e-mail**:
O endereço e a senha de e-mail do usuário. O servidor é o do ambiente (ADR 0070).
_Avoid_: SMTP, perfil

**Perfil**:
Conjunto de permissões de um usuário dentro de uma empresa. O perfil local abre todas as telas do Hardness.
_Avoid_: usuário, empresa

**Sessão**:
O período em que um usuário está dentro do FX ERP, do login até sair ou expirar. Guarda a empresa em que ele está trabalhando, que ele pode trocar sem sair.
_Avoid_: login

**Shell**:
O desktop logado em volta da área de trabalho. Reúne a marca, a empresa, o menu, o usuário e as abas.
_Avoid_: menu, paleta, tema

**Flutuante do usuário**:
A superfície do shell aberta pelo usuário, com a identidade dele nesta empresa, a densidade e sair.
_Avoid_: menu, janela

**Tela**:
O programa de um módulo, na rota dele. Existe fechado.
_Avoid_: aba, janela, miolo

**Tela livre**:
Tela cujo miolo inteiro é desenhado só para ela. Não tem faixa da lista; o que a divide por dentro é seção.
_Avoid_: janela livre, tela genérica, faixa da lista

**Tela genérica**:
Tela cuja lista é a padrão e cuja edição é uma ficha ou uma janela.
_Avoid_: tela livre, janela livre

**Aba**:
Uma abertura de uma tela do menu. O nome é o dessa tela, mesmo quando a faixa mostra outra no miolo.
_Avoid_: janela, tela

**Ficha**:
Aba que edita um registro.
_Avoid_: janela, seção

**Janela**:
O que flutua sobre a área de trabalho. A que uma aba abre fecha com ela. A que o shell abre fica até a pessoa fechar.
_Avoid_: aba, tela, ficha

**Janela livre**:
Janela de um registro com desenho próprio, sobre a lista da tela.
_Avoid_: ficha, tela livre

**Menu**:
Os grupos e os itens de aba ou janela que um perfil pode abrir.
_Avoid_: paleta, atalho, faixa da lista

**Paleta**:
A escolha, no centro da área de trabalho, de um item do menu.
_Avoid_: menu, atalho, busca de cliente, recente, ação da aba, faixa da lista

**Miolo**:
O que a aba ou a janela desenha por dentro.
_Avoid_: shell, tema

**Faixa da lista**:
Os destinos lado a lado no miolo de uma tela com lista: outra lista dela, ou outra tela. Mostrar outra tela não abre outra aba.
_Avoid_: aba, seção, menu

**Seção**:
Grupo titulado dentro do miolo.
_Avoid_: aba, janela, faixa da lista

**Lupa**:
A escolha de um registro de outra tela, num campo ou num filtro. Abre a lista dessa tela numa janela e mostra o título do registro.
_Avoid_: aba, ficha

**Tema**:
O conjunto único de tokens do desktop.
_Avoid_: tema-claro, tema-escuro, tema-2021, shell

**Token**:
Valor nomeado de cor, tipo ou densidade compartilhado pelo shell e pelo miolo.
_Avoid_: tema

**Densidade**:
O passo de tipo e espaçamento do miolo. O usuário escolhe o passo.
_Avoid_: zoom, fonte, tema

**Filtro obrigatório**:
Lista que só consulta depois que a pessoa preenche algum filtro.
_Avoid_: pesquisa obrigatória, filtro lembrado

**Arranjo**:
A escolha do usuário sobre uma lista: a ordem das linhas, a ordem das colunas, as colunas escondidas, a largura das colunas e a coluna congelada. Acompanha o usuário, em qualquer empresa.
_Avoid_: personalização, filtro, densidade

**Coluna escondida**:
Coluna de uma lista que o usuário tirou da grade e pode trazer de volta.
_Avoid_: coluna oculta, filtro

**Coluna congelada**:
A coluna da lista que o usuário prende na borda esquerda da grade. Uma só por lista, e a ordem dela no arranjo não muda.
_Avoid_: pin, coluna fixa, freeze
