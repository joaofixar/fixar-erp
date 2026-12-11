---
status: accepted
---

# O shell passa a dono do chrome e o legado abre dentro da aba

O menu já saiu do Hardness. O shell ainda entra na frente das globais dele para criar a aba, medir a área e ler empresa e usuário da página. A tela nova e a tela do legado convivem nesse chrome, e a pessoa navega nas duas pelo mesmo menu.

O shell passa a dono das abas, do menu pela rota que já existe, da empresa e do usuário. Tela nova abre na aba sem o Hardness criar a janela. Entrada que ainda é tela do Hardness abre o diálogo dela dentro da nossa aba. Por dentro dessa tela, abrir outra janela continua funcionando: o shell oferece a porta que o legado já chama. O que a pessoa vê é o mesmo menu e as mesmas abas.

A página logada continua a do Hardness, com o sino, a troca de empresa e o diálogo do legado. O framework segue lendo a sessão do Hardness. A porta do dia a dia sai dessa página: fica uma página React antes do shell.

## Considered Options

- Tirar o Hardness inteiro junto com o shell. As telas que ainda não migraram deixariam de abrir.
- Deixar o shell como adaptação e só mudar o flutuante do usuário. O chrome continuaria entrando na frente das globais.
- Trocar também a porta das contas especiais. `root`, `hard_*` e a conta 63 teriam de ser copiados agora, e o dono ainda não decidiu manter esse acesso.

## Consequences

- Os quatro tickets do usuário no shell não incluem esta saída. O flutuante continua um esforço próprio.
- Uma tela do legado, aberta pelo menu ou por um botão dentro de outra, segue abrindo até migrar.
- A porta do dia a dia é uma página React, antes do shell, com os mesmos tokens. Pede login e senha e, quando há mais de uma empresa ativa, pede a empresa. Entra pela classe de sessão, que já grava as chaves que o legado lê.
- Sair e a sessão vencida voltam para essa página. A porta do Hardness não tem link nela.
- Esqueci a senha pede o login e dispara o mesmo envio de link. A página que o link abre permanece a de hoje.
- Se o endereço já vier com a transação de autorização, entrar retoma essa autorização. Sem ela, entrar abre o shell. A página não oferece uma opção de conectar.
- `root`, `hard_*` e a conta 63 continuam só na porta do Hardness, pelo endereço dela.
- A sessão que o framework lê continua a do Hardness enquanto houver tela do legado nesta página.
- O chrome e a porta são montados com os componentes do desktop, no desenho dos blocks, pintados pelos tokens. A densidade e o tema único continuam. O miolo de uma tela do Hardness permanece com a cara dele até a tela migrar.

Este ADR separa, nos ADRs 0023 e 0027, a saída do chrome da saída das contas especiais. O chrome e a porta do usuário comum saem agora. As contas especiais ficam.
