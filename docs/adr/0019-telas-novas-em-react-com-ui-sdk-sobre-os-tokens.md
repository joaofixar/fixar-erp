---
status: accepted
---

# Tela nova do desktop é React com o UI SDK, pintada só pelos tokens

As telas novas do desktop são escritas em React 19 sobre as partes sem estilo do UI SDK da Vercel (`@ui-sdk/core` e `@ui-sdk/react`), em `frontend/src/desktop/`. O UI SDK entrega o comportamento: foco, teclado, popups, formulário e acessibilidade. O visual é o nosso: cada componente pinta as partes com classes `tw:` que leem os design tokens (ADR 0009) e o passo de densidade. A folha pronta do UI SDK (`web.css`) não entra, porque a identidade do desktop é uma só (ADR 0010). O shell e as telas do Hardness seguem como estão, e as duas coisas convivem na mesma página.

Uma tela se monta com os componentes de `componentes/` e, quando é lista com formulário, com o layout único de `tela/`: o que muda de uma tela para outra é o que a `Fonte` entrega (`tela/contrato.ts`).

## Considered Options

- Seguir no jQuery atualizado. As cinco regras do frontend (`CODING_STANDARDS.md`) pedem componente com estado, foco e teclado previsíveis, que no jQuery se escreve à mão em cada tela.
- Vue ou outra biblioteca. O UI SDK tem as partes para React, e o protótipo da `cad015` provou o convívio com o shell.
- Usar o `web.css` do UI SDK e ajustar por cima. Seriam dois vocabulários de cor, raio e sombra no mesmo desktop.
- Pacote de componentes pronto (shadcn e parecidos). Traz visual e densidade de produto web, e a grade de ERP ficaria de fora do mesmo jeito.

## Consequences

- Os tokens saíram de `entrada.css` para `frontend/src/tokens.css`. O shell e os componentes importam o mesmo arquivo. Token novo entra ali.
- O atalho mora no botão. `Botao atalho=…` mostra as teclas ao lado do rótulo e, quando elas são apertadas, aperta o botão. Ação desabilitada ou em andamento não roda por fora, e não existe atalho sem rótulo. As teclas de cada função ficam numa tabela só, `desktop/atalhos.ts`.
- O atalho vale na tela em uso, a última que recebeu o foco, e para enquanto há janela aberta nela. Com várias telas em abas, só uma responde.
- A grade não vem no UI SDK. `componentes/grade-primitivo.ts` é um primitivo nosso, escrito com as peças do `@ui-sdk/core`.
- A ordem das camadas de CSS é da página inteira e a primeira folha a carregar decide. O `shell.css` declara `ui-sdk, theme, base, utilities`, inclusive as camadas que só os componentes usam. Sem isso a base dos componentes ficava acima das utilities e as apagava.
- O tema do Hardness e o jQuery UI não usam camada, e CSS sem camada ganha de qualquer camada. Dentro de `[data-fx-react]`, uma regra sem camada com `all: revert-layer` devolve cada propriedade ao que as camadas dizem. O seletor leva `:is(#fx-acima-do-legado, *)` só para ter a especificidade de um id.
- Os atalhos do Hardness (`shortcut.js`) escutam o `document` inteiro. O shell cerca cada um para ignorar a tecla que nasce dentro de `[data-fx-react]` (`shell/teclado.ts`). Sem a cerca, Enter no filtro de uma tela em React consultava a grade do Hardness que estava atrás.
- O mostruário (`npm run mostruario` em `frontend`) mostra os tokens, cada componente nos seus estados e a tela de lista, com dados de exemplo, nos três passos. A saída dele fica em `frontend/.mostruario/`, fora do git.
- `testes/tela-de-lista-anda-pelo-teclado.mjs` roda o percurso de teclado no mostruário. `testes/tela-em-react-convive-com-o-hardness.mjs` monta a tela de exemplo numa aba do desktop logado e compara o estilo calculado, elemento a elemento, com o da tela sozinha.
- O pacote das telas vai para `backend/publico` como `telas.js` e `telas.css`, e o shell o carrega quando a primeira tela nova abre (ADR 0020).
- Botão com rótulo não leva ícone: o rótulo e o atalho já dizem o que ele faz. O ícone fica para o estado (aviso, erro, confirmação) e para o controle sem rótulo, e sai da tabela de `desktop/icones.tsx`, desenhada com o `lucide-react`.
- A máscara é do tipo do campo (`desktop/mascaras.ts`, com o `@maskito`): CNPJ, CPF, CEP, telefone, data e inteiro. A lista longa ou que depende de outro campo usa `Procura`, que acha sem acento.
- O UI SDK está em beta (`0.1.0-beta.24`). A versão fica travada no `package.json`, e subir de versão pede rodar os dois testes acima.

## Emenda (2026-12-04): tela livre

Algumas telas não são lista com ficha, como relatórios, painéis, processos e assistentes. Para elas há a tela livre: `Tela\Base::desenho()` devolve `'livre'`. A tela livre não tem `Grade.php` nem `Formulario.php` e fala só por `consulta()` e `comando()`, com a mesma C029 e a mesma rota (ADR 0020). O nó que o servidor devolve leva `data-fx-livre`.

- O desenho mora em `frontend/src/desktop/livres/{modulo}/{tela}.tsx` e entra no registro `livres/registro.ts`, pela rota. Não fica numa pasta `telas/`: o motor já mora em `tela/`, e o plural ao lado lia como a mesma coisa. `tela/TelaLivre.tsx` acha o desenho e o monta com o mesmo `QueryClient` e o mesmo `Hospede`. Rota sem desenho, ou desenho que não carregou, mostra o erro, e a tela nunca fica em branco.
- A tela livre declara o formato das próprias respostas (esquemas `zod`) e pergunta por `Fonte.consultar`.
- O `telas.js` passou a ser módulo ES com divisão do esbuild (`splitting`). Cada tela livre é um `import()` e sai num pedaço `telas-*.js`, ao lado do `telas.js`, com um segmento só (ADR 0014). O shell carrega o `telas.js` por `import()`. O `npm run build` apaga os pedaços velhos, e o `--conferir` acusa pedaço sobrando.
- Estreia: a Auditoria (`backend/prog/etc/auditoria`, no lugar da `etc007`). O teste dela é `testes/tela-livre-carrega-sob-demanda.mjs`.

## Emenda (2026-12-04): janela livre

Há tela que é lista padrão, mas cuja edição não cabe num formulário de campos: o orçamento carrega cabeçalho, itens e resumo numa janela só. Para ela há a janela livre: a tela segue `desenho()` `'react'`, com `Grade.php`, filtros e abas da lista padrão, e `Tela\Base::edicao()` devolve `'livre'`. No contrato, `Lista.edicao` leva o mesmo valor.

- Só o corpo da janela é desenho próprio: mora em `frontend/src/desktop/livres/{modulo}/{tela}.tsx` e entra no registro `JANELAS_LIVRES` (`livres/registro.ts`), pela rota. `tela/JanelaLivre.tsx` o acha e o carrega sob demanda, como o `TelaLivre`; rota sem desenho, ou desenho que não carregou, vira uma janela de aviso.
- O desenho monta a própria `Janela` — título, largura e rodapé são dele — e recebe a `Fonte`, a chave da linha, a aba da lista e o `aoFechar`. Os dados vêm por `Fonte.consultar`, com esquemas `zod` do próprio desenho, e o que gravar vier a precisar fala por `comando()`.
- Estreia: o C.R.M. (`backend/prog/ven/crm`): orçamentos e a aba Pedidos na lista padrão, e o documento na janela livre, com o vínculo empilhando outra janela.

## Emenda (2026-12-13): tela livre de um registro

A ficha é desenhada para formulários grandes e divididos em seções. Um cadastro curto e de um registro só pode ter desenho próprio sem perder as regras da rota. A tela segue `desenho()` `'livre'` e mantém `Formulario.php` e `Regras.php`. O desenho lê e grava por `Fonte.formulario` e `Fonte.gravar`, com a mesma validação, auditoria e recusa por campo da ficha.

- O nó do servidor (`Rota\Tela::noDoReact`) leva `data-fx-livre` e, quando a tela tem `registro()`, também `data-fx-ficha` com a chave. O `TelaLivre` passa essa chave ao desenho (`PropsDaTelaLivre.chave`).
- O ciclo da edição é o mesmo da ficha e mora em `tela/useEdicao.ts`, que a `Ficha` também usa. Ele cuida da leitura, da gravação, do "Gravado às", do primeiro campo com erro, da pergunta antes de descartar e do aviso de alteração ao `Hospede`. O desenho escolhe só a disposição dos campos.
- Campo que o desenho não posiciona vai para o fim da primeira seção. Um campo novo no `Formulario.php` aparece sem mexer no desenho.
- Estreia: a janela do usuário (`backend/prog/cad/usuario`, ADR 0033), com cabeçalho de quem está na sessão, cadastro e caixa de e-mail num corpo só e o telefone (DDD e número) num campo. O teste é `testes/janela-do-usuario-no-mostruario.mjs`.
