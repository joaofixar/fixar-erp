---
status: accepted
---

# A tela nova fala JSON na mesma rota, e o cadastro grande edita em ficha

A tela do framework (`backend/prog/{modulo}/{tela}/`) continua com uma rota só. O mesmo endereço responde HTML para o desktop do Hardness e JSON para a tela em React, conforme o pedido traga `?formato=json` ou `Accept: application/json`. O que a tela declara (grade, formulário, regras, permissão) é um só, e o `Fx\Framework\Json\Desenho` o traduz para o formato de `frontend/src/desktop/tela/contrato.ts`. Sem sessão a resposta é 401, sem a permissão é 403, e nada fica em cache.

A tela que se declara `react` continua abrindo pelo `abrirJanela` do Hardness, que é quem cria a aba. Para esse pedido o servidor devolve só um nó `<div data-fx-tela="/fx/cad/clientes/">`. O shell acha o nó, carrega o pacote das telas (`backend/publico/telas.js` e `telas.css`) na primeira vez em que uma tela nova aparece e monta a tela dentro dele.

O cadastro com muito campo edita em ficha: uma aba inteira do desktop, com o nome do registro, um formulário só dividido em seções e um Gravar. A tela pequena segue editando em janela sobre a lista. Quem escolhe é a tela (`edicao: 'ficha' | 'janela'`).

A primeira tela real são duas, Clientes e Fornecedores, sobre a mesma D024 do Hardness (`backend/prog/cad/d024/`), cada uma com o seu papel (`D024_Flag_Cliente`, `D024_Flag_Fornecedor`). O banco é o do Hardness, tabela por tabela, porque o histórico entra pelo backup dele.

## Considered Options

- Uma API separada (`/api/…`). Seriam duas declarações da mesma tela, uma para o HTML e outra para o JSON, e a regra gravada num lugar podia faltar no outro.
- Montar a página inteira em React, fora do desktop do Hardness. As telas que ainda são do Hardness precisam conviver na mesma faixa de abas até serem trocadas.
- Editar em janela com as seções em abas, como o Hardness. A janela de 960 por 583 obrigava a espremer os campos, e a lista atrás não ajuda quem está editando.
- Uma rota por seção do formulário, com um Gravar em cada. Quem cadastra teria de lembrar o que já gravou.
- Um registro por papel na D024. O mesmo CNPJ teria dois cadastros, dois endereços e dois limites.

## Consequences

- O contrato tem uma fonte só. Os esquemas em `tela/contrato.ts` são `zod/mini`, os tipos saem deles, e a resposta que foge do formato vira erro na tela com o caminho do campo, em vez de tela em branco.
- As leituras passam pelo `@tanstack/react-query`, com um `QueryClient` só para todas as telas da página. Gravar na ficha invalida a lista de origem: ao voltar, ela já mostra o registro.
- A ficha é uma aba com raiz própria (`fx-ficha-N`). Um registro tem uma ficha: abrir de novo traz a que já está aberta. Fechar volta para a aba que a abriu, com o foco na linha.
- O desenho da ficha (emenda de 2026-12-04): em cima, uma faixa branca que não rola, com o nome do registro, o resumo, as ações à direita (Gravar por último) e as seções em abas sublinhadas. Embaixo, sobre o fundo da área, cada assunto da seção é um cartão, numa coluna centrada de até 72rem (`--container-ficha`). A primeira versão era toda branca, da largura da área, com as ações numa barra à esquerda. O desenho saiu de um protótipo com três variantes. Ficaram de fora a página única com índice lateral e o painel lateral com resumo; o painel volta à mesa quando as listas do registro existirem.
- Alteração não gravada segura o fechamento, pelo × da aba e pelo Fechar, e pergunta. É a única confirmação da ficha.
- A troca de empresa ou de usuário fecha todas as abas. Se alguma tela tem alteração não gravada, o shell pergunta uma vez, antes de trocar, e lista essas abas (emenda de 2026-12-04). A tela avisa quem a hospeda pelo `marcarAlterada` do `Hospede`. A janela do Hardness não avisa nada: o que estiver digitado nela continua se perdendo na troca, como sempre.
- A seção com erro mostra a contagem, e o foco vai ao primeiro campo errado, trocando de seção se for preciso. As seções ficam montadas: o que foi digitado numa não se perde ao olhar outra.
- O servidor diz, por campo, o que o desktop precisa para desenhar: tipo (`cnpj`, `cpf`, `cep`, `telefone`, `data`, `inteiro`…), largura na grade de 12, `dependeDe` (a cidade pede as opções da UF), `quando` (o CNPJ só aparece para pessoa jurídica) e `confere`.
- `confere` é a conferência ao sair do campo. No CNPJ e no CPF ela nunca deixa nascer um segundo registro: no mesmo papel é erro com atalho para abrir o cadastro; no outro papel é aviso com a ação "Tornar também fornecedor" (ou cliente), que marca o flag no registro que existe; inativo oferece reativar. A gravação confere de novo.
- O `telas.js` tem 1,78 MB sem minificar (366 kB com gzip) e só é pedido quando a primeira tela nova abre. A ADR 0015 continua valendo para ele: saída commitada e legível. Minificar é uma decisão em aberto.
- O `Hospede` (`tela/hospede.ts`) é o que a tela pede a quem a abriga: abrir ficha, dar nome à aba, fechar, avisar que voltou. O shell é um hóspede, o mostruário é outro, e a tela não conhece o Hardness.
- A permissão das duas telas é, por ora, a C029 1 (Cliente/Fornecedor). Alterar o cadastro que já saiu do pré-cadastro continua pedindo a 103, como no Hardness (`D024.php:5-15`). Cada tela ganha a sua permissão quando os números forem criados.
- O que a D024 guarda como zero ou data vazia (`0`, `00/00/0000`) abre vazio no campo. O plano da ficha diz qual valor é o vazio de cada coluna (`'vazio' => '0'`).
- Ficam para depois, com o registro já gravado: Contatos, Endereços, Documentos, Agenda, Créditos e Sintegra, que carregam só quando abertos.
- `testes/clientes-e-fornecedores-no-desktop.mjs` faz o percurso no navegador contra a Base local e apaga o que criou. `backend/testes/clientes-e-fornecedores.php` cobre o contrato sem banco.

A resposta em HTML foi tirada pelo ADR 0022. Toda tela desenha em React, e o pedido sem `formato=json` recebe só o nó da tela.

## Emenda (2026-12-09): a janela genérica não cresce

Isto substitui o critério de tamanho do terceiro parágrafo. Quem edita na janela genérica (`edicao: 'janela'`) fica no formulário chapado: sem seção, sem `quando`, sem `dependeDe`, sem `calcula` e sem comando. A tela genérica que precisa de algum desses edita em ficha, mesmo com poucos campos. A janela livre fica de fora, porque desenha a si mesma: o C.R.M. tem seções e comandos.

A alternativa era ensinar a janela genérica a desenhar o mesmo que a ficha, para o cadastro curto continuar flutuando sobre a lista. Seriam dois desenhos do mesmo formulário. A janela genérica permanece o formulário chapado.
