---
status: accepted
---

# O desktop servido é o sistema.js da Fixar, fora da publicação

O desktop do Hardness é `static/js/sistema.js`, que a publicação envia ofuscado numa linha só. Para escrever o desktop em TypeScript e sair do jQuery 1.6.2, a Fixar precisa de um arquivo que consiga ler e alterar. Esse arquivo é `backend/publico/sistema.js`. Ele saiu do ofuscado por `ferramentas/deofuscar-js`, que reescreve pela árvore sintática e só grava depois que um comparador separado confere o resultado com a origem.

A página continua pedindo `/hardness3/static/js/sistema.js`, e uma regra nos dois `.htaccess` entrega `/fx/sistema.js`. O ofuscado permanece em `src/hardness3/static/js/`, sem ser servido, porque é com ele que o trazer do ADR 0005 faz o merge.

## Considered Options

- Gravar o legível por cima do ofuscado. O arquivo é uma linha: qualquer mudança da publicação conflita com ele inteiro, e no `trazer --sobrescrever` a publicação volta (ADR 0006).
- Usar a costura do fornecedor, que procura `static/js/sistema.js` dentro de `hardness3/framework/`. A existência dessa pasta desvia também o Smarty.
- Trocar a tag no `index.tpl`. Quem escreve a tag é o core, não o template.

## Consequences

- Mudança da publicação no `sistema.js` não chega sozinha à base. `testes/desktop-serve-o-sistema-da-fixar.sh` falha enquanto a linha `Origem: sha256` do nosso arquivo não corresponder ao ofuscado do repositório. A mudança é levada à mão, e a linha é atualizada junto.
- O ofuscador troca os nomes `_0x…` a cada publicação. Achar o que mudou entre duas publicações exige comparar as versões legíveis sem contar esses nomes. Essa comparação ainda não existe.
- `src/hardness3/.htaccess` é arquivo da publicação e o adaptador não recoloca a regra. Se o trazer levar a regra, o mesmo teste falha.
- Os nomes `_0x…` ficam em `backend/publico/sistema.js` até a parte de cada um ser reescrita. Na primeira edição à mão o arquivo deixa de ser saída da ferramenta, e `conferir.mjs` passa a valer só para uma geração nova.
- Arquivo do desktop em `/fx/` tem um segmento só. Dois segmentos caem na rota das telas do backend (ADR 0013).
- `testes/desktop-roda-com-o-sistema-da-fixar.mjs` é o percurso que roda antes e depois de cada mudança no desktop.
