---
status: accepted
---

# O framework lê a sessão do Hardness até o shell sair, e a conexão é dele

O ADR 0021 pôs o login e a sessão entre as primeiras coisas a sair do Hardness. Mas o login do Hardness (`src/hardness3/outros/login/index.php`) grava cerca de 34 chaves na sessão, e as telas do legado que ainda vão rodar por muito tempo leem essas chaves. Um login do framework teria de gravar todas elas, com as contas especiais (`root`, `hard_*`, o usuário 63 com a senha mestre e a trava por IP), e não tiraria nada do Hardness enquanto houver tela do legado.

Por isso o Hardness continua fazendo o login, e o framework lê a sessão por uma classe só. O `tela.php` deixa de tocar no `$_SESSION`. O perfil vem pronto da sessão (`Perfil_Usuario`), sem recalcular pela C019, para não haver uma segunda fonte que diverja da do legado. A conexão com o banco deixa de vir do `hardness3/bibliotecas/confUsuario.php` e passa a vir de variáveis de ambiente do serviço web. A pasta de dados da base (`dados_usuarios/{base}`) continua a mesma, porque é dado e não código.

O login do framework vem quando o menu (ticket 16) e o shell (ticket 17) saírem do Hardness, e aí a troca acontece dentro da classe de sessão.

## Considered Options

- O framework assumir o login agora, gravando a própria sessão e as chaves do legado. É reescrever o login inteiro para manter o legado de pé, sem tirar nada do Hardness.
- O framework ler a sessão do Hardness para sempre. Contraria o ADR 0021.
- Ler a conexão de um arquivo PHP fora do git, no molde do `confUsuario.php`. A variável de ambiente é o padrão do contêiner e não deixa senha em arquivo; se a publicação exigir arquivo, ele só define as variáveis.

## Consequences

- Sem sessão, a rota JSON responde 401 e a tela React oferece entrar de novo (já era assim: `framework/src/Rota/Tela.php:53-54`, `frontend/src/desktop/tela/http.ts:37`).
- O login do framework, a expiração, o recálculo do perfil pela C019 e a gravação das chaves do legado ficam para um ticket próprio, bloqueado pelos tickets 16 e 17.

Este ADR muda o ADR 0021 na ordem de saída: o login e a sessão saem depois do menu e do shell, não antes.
