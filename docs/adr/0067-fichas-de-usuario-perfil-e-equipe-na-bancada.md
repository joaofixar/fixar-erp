# 0067 — Fichas de usuário, perfil e equipe na bancada

Data: 16/12/2026

## Contexto

Depois do PR #60 (sistema próprio de acesso, ADR 0061), o Jhon achou as telas fracas: o perfil só
abria o nome (as permissões ficavam em três listas filhas, uma caixa por vez, e Clientes que vê
num comando à parte), a equipe não mostrava os membros, a ficha do usuário tinha 55 campos, muitos
sem uso na Fixar, e a janela Meu usuário tinha cara de app. Proposta com prints aprovada em 16/12
("perfeito, pode executar").

## Decisão

- **Perfil** vira janela livre (`livres/cad/perfil.tsx`; `Perfis\Ficha`, consulta `perfil` e
  comando `gravarPerfil`): nome, Clientes que vê e Aprova qualquer alçada no topo; módulos
  (`C029_Grupo`) à esquerda com caixa de três estados; permissões à direita com busca em todos os
  módulos, Todas/Liberadas/Bloqueadas e Liberar/Bloquear as mostradas; Copiar de outro perfil. Tudo
  fica pendente ("alterada") até o Gravar, que manda só a diferença. As permissões continuam na
  C030 (o legado lê dali) e o `Acesso::refletir` leva ao sistema novo. Clientes que vê e alçada só
  gravam depois da virada; antes, a ficha avisa.
- **Equipe** vira janela livre (`livres/cad/equipe.tsx`; `Equipes\Ficha`, consulta `equipe` e
  comando `gravarEquipe`): grade de membros com papel, login, clientes na carteira e orçamentos no
  mês; incluir pela busca de usuário, trocar papel e tirar pelos marcados. Regra nova no
  `Equipes::gravar`: o vendedor fica numa equipe só (o legado guarda um supervisor); o responsável
  pode estar em várias.
- **Usuário** segue na ficha genérica da bancada (já no modelo F), numa seção só com os assuntos
  Identificação, Restrições de acesso, Vendas, Compras e Caixa de e-mail; a aba de empresas passa a
  se chamar Empresas e perfis. Compras só aparece para o comprador (`quando`), e a ficha genérica
  passa a esconder o assunto inteiro quando todos os campos dele estão escondidos. Saíram da ficha
  (as colunas ficam na C007): CPF, CNPJ, CRC, código de barras, endereço, departamento, expedição,
  IPV, etiqueta de transporte, nome no e-commerce, programação de vendas, supervisores (vêm da
  equipe), cota diária, ativar cliente inativo e alçada de OC por empresa/grupo.
- **Meu usuário** ganha o desenho da bancada: barra de comandos no topo, rótulo ao lado, blocos
  planos e Meu acesso como inspetor. CPF e endereço saíram também.
- Correção: o `Reflexo::perfil` apagava as permissões próprias (`vendas.alcada.sem_limite`) ao
  refletir o perfil do legado; agora só troca as que vêm da C030.

## Consequências

- As listas filhas Menu/Ações/Relatórios do perfil seguem no servidor (rotas e testes), mas a
  janela do perfil não as usa. Relatórios (C028) não estão na janela nova.
- Antes da virada o supervisor do legado não se edita mais pela ficha do usuário: as equipes são o
  caminho, e elas pedem a virada.
