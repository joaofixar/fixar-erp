---
status: accepted
---

# Uma porta só, e as contas do fornecedor recusadas em todas

O sistema tem uma porta: a nova, em `/login`. As outras telas de login do Hardness ainda respondem (a antiga, celular, coletor, tablet, balanço, apontamento, PDV e B2B). Em algumas delas, na configuração que a nossa instalação gera, a senha das contas do fornecedor (`root` e `hard_*`) não protegia a conta 63. Reproduzido em 30/12/2026 numa base descartável, com uma conta 63 fictícia. Não depende de a conta 63 ter o login original do fornecedor: a maioria das portas recusa a 63 com outro login, mas o login do celular (`mobile/phone/login.php`) e o do tablet marcado para não usar (`mobile/tablet_nao_usar/login.php`) não têm essa trava.

Decisão:

- `root` e todo login começado por `hard_` recebem 403 em toda porta, antes de qualquer código do Hardness. Maiúsculas e espaços em volta não mudam a regra.
- A regra fica no arquivo que o PHP carrega antes de todo pedido: `infra/docker/php/compatibilidade.php` na base local e `compatibilidade.prod.php` na produção. As duas cópias são iguais e mudam juntas.
- Ela conhece o nome do campo de login de cada porta. Porta nova do fornecedor com outro nome de campo entra na lista e em `testes/contas-do-fornecedor-nao-entram.sh`.
- No tablet marcado para não usar, a mesma regra recusa a conta 63 com qualquer login, depois que a porta diz de quem ele é e antes de a sessão ser gravada. A pessoa comum continua entrando ali.
- O nginx responde 403 em três telas, com e sem o `/hardness3` no endereço:
  - o login do celular, que na nossa imagem dá erro 500 para todos: fechar não tira acesso de ninguém;
  - `mobile/honeywell/verificaLogin.php` e `mobile/coletor/validaLoginPorId.php`, que abrem sessão sem conferir senha. Segundo o dono, em 30/12/2026, ninguém usa. O resto das duas pastas continua como está.
- Cada tentativa vai para o log com o login e o endereço de origem, sem a senha.
- A porta nova não muda: recebe o login em JSON e já recusa essas contas. A conta 63 entra por ela com a própria senha (ADR 0036).

## Considered Options

- Corrigir cada porta no código do fornecedor. A próxima publicação dele traria o trecho de volta.
- Bloquear `root` e `hard_*` no nginx. Ele não lê o corpo do pedido, onde vai o login. Serve para fechar um endereço inteiro, e é o que se faz com as três telas acima.
- Fechar também o tablet marcado para não usar. Ele ainda abre para quem tem a senha no formato antigo; sai na etapa dos endereços antigos.

## Consequences

- O fornecedor perde o acesso com conta própria. Se precisar dar suporte, recebe um usuário comum, com perfil e auditoria.
- Quem tem um login começado por `hard_`, inclusive um cliente do B2B, não entra por nenhuma porta.
- O login antigo continua no ar para as outras contas. Fechar os endereços dele é a etapa seguinte.
- A regra vale na produção depois de publicar a imagem.
