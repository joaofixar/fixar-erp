# 0055 — Favoritos e registros recentes na árvore

Data: 15/12/2026

## Contexto

O mockup do modelo F mostra, no topo da árvore, os registros que a pessoa usa sempre (o
orçamento 174688, um cliente) e não só telas. A árvore da ADR 0048 tinha fixadas e recentes de
tela; reabrir um documento pedia o Ir para (F6) com o número.

## Decisão

- `shell/preferidas.ts` guarda, por login no localStorage, `registros` (os 8 últimos documentos
  ou fichas abertos) e `favoritos` (os marcados com a estrela). Um registro é `{rota, aba, chave,
  titulo}`; a rota é a raiz do menu (`ven/crm`), não a rota do nó (`/fx/ven/crm/`), porque é
  por ela que a aba da tela abre sem repetir.
- `abrirFicha` e `abrirDocumento` registram; `identificar` passa o título que o documento deu à
  aba ("Orçamento Nº 174688") para as duas listas.
- A árvore ganha "Favoritos" no topo e "Registros recentes" depois de Recentes. O clique segue o
  caminho do Ir para (`abrirRegistroDaTela`): volta à aba do documento se já estiver aberta. O
  código da linha é o da tela (PED quando a aba é pedidos no C.R.M.).

## Consequências

- Os favoritos ficam no navegador: trocar de máquina perde a lista. Levar ao servidor fica para
  quando houver preferências do usuário no banco.
- Registro de tela legada não entra: só as telas novas chamam `abrirFicha`/`abrirDocumento`.
