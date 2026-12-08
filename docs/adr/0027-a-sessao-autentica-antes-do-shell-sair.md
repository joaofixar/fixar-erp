---
status: accepted
---

# A sessão autentica antes do shell sair, e a porta continua no Hardness

O ADR 0023 deixou o login para quando o menu e o shell saíssem do Hardness. O menu já saiu. O shell ainda é do Hardness, e as telas do legado ainda leem as chaves que o login dele grava. Esperar o shell para a classe aprender a autenticar segura o backend num trabalho que é do front.

A classe de sessão passa a abrir a sessão de um usuário comum: senha, empresa, perfil, horário e as chaves que o legado lê. A página de login do Hardness continua sendo a porta do desktop até o shell trocar. As contas especiais (`root`, `hard_*` e a senha mestre do usuário 63) ficam nessa porta. Copiá-las agora alargaria um acesso que o dono ainda não decidiu manter.

## Considered Options

- Trocar a porta agora. O desktop passaria a entrar pela classe, e o shell velho quebraria no meio da migração.
- Copiar as contas especiais para a classe. O ADR 0023 recusou isso enquanto a porta não sai, e a decisão de quais contas ficam ainda não foi tomada.

## Consequences

- Este ADR muda o ADR 0023 na ordem: a classe autentica antes do shell. A porta e as contas especiais continuam como o 0023 deixou.
- O teste da classe usa o banco falso. `entrar-na-empresa.sh` segue provando a porta do Hardness, não a classe.
