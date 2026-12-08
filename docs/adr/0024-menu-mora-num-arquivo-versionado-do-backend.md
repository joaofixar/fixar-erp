---
status: accepted
---

# O menu mora num arquivo versionado do backend, não numa tabela

O menu do desktop vem de `src/hardness3/bibliotecas/menu.php`, um arquivo do fornecedor com 80 entradas ativas e 98 comentadas. Cada entrada tem grupo, nome, o id da C029 que a libera e a ação em JavaScript (`abrirJanela(...)`). O Hardness filtra pelas permissões do perfil, o `fxMenuDoShell` (`backend/publico/menu.php`) acrescenta os extras do framework, e o shell lê o que o Hardness desenha. Trocar uma entrada para uma tela nova é editar o arquivo do fornecedor.

O menu passa a morar num arquivo de dados do `backend/`, que é a fonte única desde já: alimenta o menu que o Hardness desenha (pelo `fxMenuDoShell`, que deixa de usar o `menu.php`) e a rota `/fx/menu`, em JSON, que o shell vai ler quando sair do Hardness (ticket 17). Cada entrada tem grupo, nome, id da C029 (opcional; sem ele, aparece sempre), atalho (opcional) e um destino só: a tela do framework (`modulo/tela`) ou a ação do legado, copiada como está. Migrar uma tela é trocar o segundo pelo primeiro. A C029 continua sendo a lista de permissões; o menu só aponta para ela.

## Considered Options

- Uma tabela no banco (nova, ou colunas na C029), para que trocar uma entrada fosse mudar dado. A troca sempre acontece junto com a migração da tela, num commit; a tabela ficaria fora do diff, precisaria de carga na Base local e não serviria na produção, que é só leitura.
- Manter o `menu.php` do fornecedor como fonte até o shell sair. Seriam dois menus para manter iguais, o do Hardness e o da rota.
- Traduzir os tamanhos e posições do `abrirJanela` do legado em campos da entrada. Somem quando a tela migra.

## Consequences

- Os extras que dependem do pedido (Apps, Loja, Integrações, GNRE, Reforma Tributária, painéis com token) continuam como código, aplicados por uma função só às duas saídas.
- As 98 entradas comentadas não vão para a fonte nova; o histórico do git as guarda.
- Uma mudança no `bibliotecas/menu.php` que chegar numa publicação do fornecedor não aparece sozinha: a conferência da publicação (ADR 0005) avisa, e a entrada é levada à mão.
- O modo em que o suporte edita as permissões pelo menu (cookie `editarMenu=hardness`) continua lendo o `menu.php` antigo. Os ids da C029 são os mesmos, então a edição da C030 segue valendo; nomes e destinos podem ficar velhos ali até o Hardness sair (ticket 35).
