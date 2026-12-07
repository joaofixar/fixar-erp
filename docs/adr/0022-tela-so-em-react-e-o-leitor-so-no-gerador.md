---
status: accepted
---

# A tela do framework só desenha em React, e o Leitor do legado fica só no gerador

O framework tinha dois desenhos para a mesma tela. No caminho HTML, o `Html\*` montava a grade e o formulário dentro da janela do Hardness, com o JavaScript do jQuery 1.6.2. No caminho React, a tela respondia em JSON (ADR 0020). Com o ADR 0021, a tela nova não depende do Hardness, e manter os dois desenhos era manter dois de cada recurso. O caminho HTML saiu. Toda tela desenha em React, que agora é o padrão de `Tela\Base::desenho()`. A rota sem `formato=json` devolve só o nó em que o desktop monta a tela, e é isso que a janela do Hardness recebe quando o menu dela abre `/fx/`.

O Leitor (`Programa` e os stubs) rodava o `grid.php` e o `form.php` do legado a cada pedido, pelo `Construtor\*::doLegado`. Ele foi para `ferramentas/legado/`. O gerador (`ferramentas/tela`) o usa uma vez para escrever o código nativo da tela, e nenhuma tela lê o legado em execução. O `Contexto` perdeu `raiz`, `g()` e `preCadastro`; a regra que precisa do pré-cadastro consulta a base.

As três telas do caminho HTML tiveram destinos diferentes:

- O cad001 foi apagado. Clientes e Fornecedores, sobre a D024, cobrem o cadastro.
- O cad015 (centro de custos) já era nativo e só passou para o React.
- O cad007 (certificados) foi reescrito nativo:
  - o arquivo é um campo do formulário (`Construtor\Formulario::arquivo`) e é guardado em `dados_usuarios/{base}/certificados/`;
  - Abrir arquivo é um comando da ficha que entrega o arquivo;
  - Excluir é o comando comum;
  - a aba Produtos é a lista filha `cad/certificadoprodutos` (T303), com o formulário ao lado.

## Considered Options

- Manter o caminho HTML para as telas que ainda abrem na janela do Hardness. A janela do Hardness já monta o React pelo nó, então o HTML não serve a nenhuma tela que o React não sirva.
- Manter o `doLegado` para as telas com muito campo. A tela ficaria presa ao `form.php` e ao `$g`, que é o que o ADR 0021 tira. O gerador escreve os campos uma vez, e a tela fica com o código nativo.

## Consequences

- Somem o `Html\*`, o `Servico\Grade`, o filtro lembrado em arquivo, a coluna livre (`celula`), a cor da linha (`corDaLinha`), os comandos de janela da `Definicao` e o `abas()` da tela.
- Campo, regra e trava que vinham do `form.php` em execução viram código na tela. Na ficha da D024, a trava de cada aba pelo perfil (231, 234, 235 e 236) virou `secao($rotulo, $somenteLeitura)`.
- O limite de texto que a tela declara foi tirado da Base local. Se o esquema mudar, a tela muda junto.
- O `tela.php` passa ao motor a pasta de dados da base (`dados_usuarios/{base}`), e a tela decide onde guarda os arquivos dela (`Regras::destinoArquivo`).
- O desktop precisa enviar o campo `arquivo` do formulário como arquivo (multipart) no Gravar. Isso fica no front.

Este ADR muda o ADR 0013 na parte do `Html`, do `Servico\Grade` e do Leitor, e o ADR 0020 na parte da rota que respondia HTML.
