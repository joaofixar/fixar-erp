---
status: accepted
---

# A conta 63 entra pela porta nova, com a própria senha

Os ADRs 0027 e 0034 deixaram as contas especiais na porta do Hardness (`/hardness3/outros/login/`), porque o dono ainda não tinha decidido mantê-las. Com a URL pública reduzida a `/login` e `/` (ADR 0035), quem usa a conta 63 ficou sem entrar pela porta do dia a dia: a classe de sessão recusava a 63 com "Login ou senha inválidos", mesmo com a senha certa.

O Jhon decidiu (13/12/2026) que as regras especiais do legado não são necessárias. A conta 63 passa a entrar pela porta nova como qualquer usuário, com a própria senha (bcrypt da C007), e abre, altera a senha e troca o avatar na janela do usuário como as outras. `root` e `hard_*`, contas do fornecedor, continuam recusadas na porta nova.

## Consequences

- A senha mestre do legado não vale na porta nova. Só a senha da própria C007 abre a sessão.
- As permissões da 63 seguem as do legado: `Permissoes` continua tratando a 63 como root (todas as C029).
- A lista de usuários (`cad/usuarios`) continua sem mostrar a 63 para os outros.
- Desde 28/12/2026 a porta nova recusa, depois de conferir a senha, o usuário ausente (`C007_Flag_Ausente` S) e o só de dispositivo móvel (`C007_Dispositivo_Acesso` 2), como a do Hardness (`outros/login/index.php:190-193`). A de lá também recusa a marca vazia; a nova só recusa quem está marcado. A ficha de inclusão propõe Ausente "Não"; a do Hardness propõe "Sim". A 63 segue a mesma regra. As marcas são lidas da C007 também depois da virada, porque a ficha do usuário grava nela.
- A porta do Hardness continua no ar para as outras contas. `root` e `hard_*` são recusados nela e em todas as outras desde o ADR 0075. A senha mestre não entra por ela: a configuração que geramos não a define. Corrigido em 30/12/2026; antes, este ADR dizia que as três entravam.
