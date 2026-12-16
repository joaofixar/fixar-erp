# 0061 — Acesso próprio, com espelho no legado

Data: 16/12/2026

## Contexto

O acesso de uma pessoa sai hoje de três lugares que não se conversam: o perfil (C019 por empresa,
C021, C030 com uma linha S ou N por C029), o tipo comercial em `C007_Flag_Vendedor` (V, S, D, C),
que decide cargo, alçada e quais clientes a pessoa vê, e regras fixas no código (root = usuário 63
ou `C007_Usuario_Suporte`, `doVendedor` no menu, `Carteira`). A permissão é um número: o legado
testa `c029Ids[n]` em 491 pontos de 133 arquivos, e as telas novas devolvem 84, 18, 99.

O Jhon (16/12) escolheu ter um sistema próprio de usuários, perfis e permissões já na fase 1, sem
esperar a migração das telas legadas (69 entradas do menu ainda são legado). Plano aprovado:
https://claude.ai/artifact/5TaBMhzBsG4sNHaapNY4B7.

O legado decide o acesso em `reprocessarEmpresaAtual` (`bibliotecas/funcoesGerais.php`): acha o
perfil por C007 → C019 → C021 (a primeira C019 da empresa), monta `c029Ids` pela C030 com S, soma
53, 54 e 84 para o usuário 63, e carrega a linha inteira da C007. C007, C019, C021 e C030 ficam no
APCu (`recuperarCacheTabela`, chave `cache{TABELA}-{banco}`); o `mysql_query` do Hardness refaz o
cache quando grava, o mysqli do framework não.

## Decisão

- Tabelas próprias em utf8mb4 (`infra/banco/acessos.sql`, aplicadas na subida do db, e
  `Fx\Dominio\Acesso\Estrutura`): `fx_usuario` (id = `C007_Id`), `fx_usuario_empresa`,
  `fx_perfil` (id = `C021_Id`, com administrador e visibilidade), `fx_perfil_permissao` (só as
  liberadas, por chave), `fx_usuario_comercial` (tipo, supervisor, substituto, cotas, comissão) e
  `fx_acesso_estado` (de onde vem o acesso: `legado` antes da virada, `fx` depois). O usuário e o
  perfil mantêm o número do legado porque centenas de colunas do banco apontam para eles.
- O catálogo de permissões mora no código (`Catalogo`): cada chave aponta para uma C029, de um
  para um. Toda C029 vale desde o início como `legado.N`; dar nome é pôr a chave em
  `Catalogo::NOMEADAS`, e `Catalogo::normalizar` troca a `legado.N` pela nova nos perfis.
- `Importacao` traz C007/C019/C021/C030 para as tabelas próprias, numa transação, quantas vezes
  for preciso, enquanto a fonte for o legado. Depois da virada recusa.
- `Espelho` grava de volta, de mão única, o que o legado lê: as colunas de acesso e comerciais da
  C007 (cria a linha para usuário novo), as C019 do usuário, o nome na C021 e a C030 (S nas C029 das
  chaves do perfil, N nas outras; linha nova só para S). `Espelho::limparCache` apaga as chaves do
  APCu para a tela legada reler.
- `Conferencia` compara, usuário por usuário e empresa por empresa, o que o legado dá
  (`Permissoes::doPerfil`) com o que as tabelas próprias dão (`Leitura::c029`), mais login, ativo,
  senha, tipo comercial, supervisor, horário e IP. A virada só acontece com a lista vazia.
- Ferramenta `backend/ferramentas/acessos.php` (importar, conferir, ou os dois), no contêiner web.

## Consequências

- Este passo não muda nada para quem usa: o login, o menu e as telas seguem lendo o legado.
- Próximo passo (virada): login, sessão, menu e `Contexto::pode` passam a ler as tabelas próprias,
  as telas pedem permissão por chave, o administrador substitui o 63, e cada gravação de usuário ou
  perfil chama o `Espelho` na mesma transação e limpa o cache. A importação deixa de rodar.
- O espelho pelo terminal não limpa o APCu do PHP-FPM; só a gravação pelo servidor web limpa.
- Achado: as telas novas de perfil (cad/perfilacessos, `Servico\Marcacao`) gravam a C030 sem
  limpar o cache do legado, então a tela legada pode seguir com o acesso antigo até o PHP reiniciar.
  A virada resolve, porque a gravação passa pelo espelho.
- Saem no fim da migração: o espelho, C019, C021, C030, `C007_Id_Perfil`, as chaves
  `C021_Visualizar_*` e as colunas mortas da C007.

## Virada (segundo passo)

- O framework não conhece as tabelas próprias: define `Seguranca\FonteDeAcesso` e `Seguranca\Acesso`;
  o backend registra `Dominio\Acesso\Fonte` no autoload. A fonte só responde quando
  `fx_acesso_estado.fonte = 'fx'`; antes disso tudo segue lendo C007/C019/C030.
- Com a fonte ativa: `Sessao` confere conta e empresas por ela (conta `sistema` não entra), grava o
  último acesso e regrava a senha base64 em bcrypt no primeiro login que confere;
  `Permissoes::doPerfil` dá as C029 das chaves do perfil, ou todas para o administrador;
  `Acesso::administrador` substitui o 63 no menu e no shell. As telas legadas do Hardness seguem com
  o perfil da C030 (o administrador ali vale o que o perfil dele der).
- A virada é um comando (`acessos.php virar`): importa, confere e só troca a fonte com zero
  diferença. `acessos.php voltar` devolve ao legado. `acessos.php administrador LOGIN sim|nao`.
- Enquanto Usuários, Perfis e Meu usuário gravarem no legado, `Acesso::refletir` (chamado pela
  ficha, exclusão, marcação, troca de senha e cópia de perfil depois de confirmar) limpa o cache do
  legado sempre e, depois da virada, traz aquele usuário ou perfil de volta para as tabelas
  próprias (`Reflexo`), sem mexer no administrador. Isso resolve o achado do cache da C030.

## Equipes e visibilidade (terceiro passo)

- `fx_equipe` e `fx_equipe_membro` (responsável ou vendedor), só para vendas; gravam só depois da
  virada (`Equipes`). Para o legado: o vendedor ganha como supervisor (C007_C007_Id) o primeiro
  responsável da primeira equipe ativa; o responsável vira 'S' (salvo diretor); membro sem tipo, 'V'.
- `fx_perfil.visibilidade`: todos (padrão da importação), equipe ou meus. `Visibilidade::vendedores`
  alimenta a `Carteira` (clientes, orçamentos, pedidos, títulos, limites). O vendedor de fato fica
  sempre em "meus". Antes da virada, só o 'V' tem recorte, como hoje.
- O "Diretor" não vira perfil: os usuários com 'D' seguem marcados (tipo diretor, "Diretoria
  (importado)" na tela) e aprovam qualquer alçada, e a nova permissão própria
  `vendas.alcada.sem_limite` (sem C029; o espelho não a leva) faz o mesmo para quem o perfil der.
  Trocar perfis de muita gente na importação faria a conferência divergir do legado, e a virada
  exige zero diferença; o enxugamento é tirar o tipo diretor usuário a usuário na tela nova.
- `fx_acesso_historico` guarda quem mudou usuário, perfil ou equipe.

## Telas (quarto a sexto passos)

- Usuários, Perfis e Meu usuário seguem gravando cadastro, empresas e marcações na C007/C019/C030
  pelas fichas do framework; o `Reflexo` traz cada gravação para as tabelas próprias. O que só existe
  no sistema novo (administrador, equipes, visibilidade, alçada sem limite) grava direto nas fx_ e
  no `fx_acesso_historico`. Quando o legado sair, as fichas passam a gravar nas fx_ e o reflexo some.
- Usuários: faixa de indicadores, inspetor (acesso, comercial, empresas; painel com permissões e
  histórico), Copiar acessos, Administrador (só um administrador dá; ninguém tira o próprio) e a
  seleção "Equipe de vendas". Aba nova `cad/equipes`.
- Perfis: colunas de uso, inspetor com quem usa e permissões, comando Vendas (visibilidade e
  `vendas.alcada.sem_limite`). Meu usuário: painel "Meu acesso", só leitura.
