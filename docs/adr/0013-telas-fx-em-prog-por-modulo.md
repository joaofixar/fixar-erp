---
status: accepted
---

# Telas do backend ficam em prog/{modulo}/{tela}

No Hardness, cada tela é uma pasta `prog/{modulo}/{tela}/` com `grid.php`, `form.php`, `tab.php` e cases dentro de um `switch`. As regras ficam espalhadas entre esses arquivos e a `configuracoes/<T>.php`. O backend mantém a mesma pasta por tela, mas com classes: `backend/prog/{modulo}/{tela}/`, namespace `Fx\Prog\{Modulo}\{Tela}`.

Cada pasta tem estes arquivos:

- `Tela.php` estende `Fx\Framework\Tela\Base`. Diz a C029 do menu (`permissao()`), os títulos, os tamanhos das janelas e as abas. É o único arquivo obrigatório.
- `Grade.php` e `Formulario.php` implementam `Tela\Parte` e devolvem a `Definicao`, montada pelo `Construtor\Grade` e pelo `Construtor\Formulario`.
- `Regras.php` estende `Tela\Regras`. Tem estes ganchos:
  - `recusa`, para permissão além da C029;
  - `depoisDeIncluir` e `depoisDeAlterar`, o gatilho da `configuracoes/<T>.php`, que roda na mesma transação;
  - `campoArquivo`, `recusaArquivo` e `destinoArquivo`, para o upload.

A rota `/fx/{modulo}/{tela}/` acha a classe pelo autoload. Nome fora de `[a-z][a-z0-9]*` ou tela sem pasta responde 404. O motor não conhece nenhuma tela:

- `Rota\Tela` despacha;
- `Servico\Grade` cuida do filtro lembrado e da página;
- `Servico\Gravacao` cuida da transação, dos ganchos, do arquivo e da T162;
- o `Html` monta o HTML, e o JavaScript para o jQuery 1.6.2 do ERP fica todo no `Html\Script`.

A definição de uma tela é nativa. Durante a migração, `Construtor\Grade::doLegado` e `Construtor\Formulario::doLegado` partem do que o Leitor captura do `grid.php` e do `form.php` do legado, com o `$g` montado a partir do `Contexto`, e a tela ajusta o resultado. O Leitor é ferramenta de transição. Quando uma tela precisa somar condições ao SQL ou deixar de depender do `$g`, ela vira nativa.

Estado em 2026-12-03:

- cad015 (centro de custos): nativo.
- cad001 (clientes):
  - a grade é nativa;
  - a aba cadastro parte do `form.php`;
  - as regras de data de atualização e de empresa estão em `Regras.php`.
- cad007 (certificados):
  - a grade e o formulário partem do legado;
  - a permissão 186/187, o upload e as colunas livres estão na pasta da tela.

## Considered Options

- Lista central de telas na rota. Era o protótipo. Cada tela nova fazia o arquivo da rota crescer, e os casos especiais apareciam como `if` no motor.
- Telas dentro da pasta servida, ao lado do ponto de entrada web. Ficaram fora dela, em `backend/prog` (ADR 0018).
- Sempre ler o legado. Cada tela ficaria presa ao arquivo ofuscado e aos stubs.
- Reescrever todas as telas como nativas já na migração. É caro e não muda o comportamento.

## Consequences

- Tela nova é uma pasta nova em `backend/prog`, sem mexer no motor.
- `Rota\Tela::atender` mantém a assinatura, então o `backend/publico/tela.php` e os testes seguem iguais. O `Contexto` é montado ali a partir dos parâmetros.
- Ficam para quando a primeira tela precisar:
  - as abas filhas (o `tab.php`) só são listadas e ainda abrem a tela do legado;
  - as ações AJAX (`*_func-ajax.php`) ainda não têm rota;
  - não há gerador de esqueleto de tela.
- A grade nativa do cad001 deixou fora os joins que nenhuma coluna nem filtro usa (D084, D013 e C004).

O caminho HTML (`Html\*`, `Servico\Grade`) e o Leitor em execução (`doLegado`) foram tirados pelo ADR 0022. O Leitor ficou só no gerador, em `ferramentas/legado/`, e o cad001 foi apagado.
