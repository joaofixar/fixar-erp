---
status: accepted
---

# Uma porta só, e as contas do fornecedor recusadas em todas

O sistema tem uma porta: a nova, em `/login`. As outras telas de login do Hardness ainda respondem (a antiga, celular, coletor, tablet, balanço, apontamento, PDV e B2B). Em algumas delas, na configuração que a nossa instalação gera, a senha das contas do fornecedor (`root` e `hard_*`) não protegia a conta 63. Reproduzido em 30/12/2026 numa base descartável, com uma conta 63 fictícia; depende de a conta 63 ter o login original do fornecedor.

Decisão:

- `root` e todo login começado por `hard_` recebem 403 em toda porta, antes de qualquer código do Hardness. Maiúsculas e espaços em volta não mudam a regra.
- A regra fica no arquivo que o PHP carrega antes de todo pedido: `infra/docker/php/compatibilidade.php` na base local e `compatibilidade.prod.php` na produção. As duas cópias são iguais e mudam juntas.
- Ela conhece o nome do campo de login de cada porta. Porta nova do fornecedor com outro nome de campo entra na lista e em `testes/contas-do-fornecedor-nao-entram.sh`.
- Cada tentativa vai para o log com o login e o endereço de origem, sem a senha.
- A porta nova não muda: recebe o login em JSON e já recusa essas contas. A conta 63 entra por ela com a própria senha (ADR 0036).

## Considered Options

- Corrigir cada porta no código do fornecedor. A próxima publicação dele traria o trecho de volta.
- Bloquear no nginx. Ele não lê o corpo do pedido, onde vai o login.

## Consequences

- O fornecedor perde o acesso com conta própria. Se precisar dar suporte, recebe um usuário comum, com perfil e auditoria.
- Quem tem um login começado por `hard_`, inclusive um cliente do B2B, não entra por nenhuma porta.
- As telas de coletor que identificam a pessoa só pelo código do usuário não usam login, e esta regra não as alcança.
- O login antigo continua no ar para as outras contas. Fechar os endereços dele é a etapa seguinte.
- A regra vale na produção depois de publicar a imagem.
