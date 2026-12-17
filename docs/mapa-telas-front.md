# Mapa das telas para o front

Levantado em 09/12/2026, na branch `framework` (`7acf5e28`). Os termos estão no `GLOSSARY.md`. A faixa da lista está no ADR 0030. A janela genérica chapada está na emenda de 2026-12-09 do ADR 0020. Tela livre e janela livre estão no ADR 0019.

## Regra

- **Tela livre:** `desenho(): 'livre'`. O miolo inteiro é um arquivo em `frontend/src/desktop/livres/{modulo}/{tela}.tsx`. Não tem faixa da lista; o que a divide por dentro é seção.
- **Janela livre:** a lista é a padrão e `edicao(): 'livre'`. Só a janela do registro é arquivo próprio, no mesmo caminho.
- **Tela genérica:** lista padrão, sem arquivo em `livres/`. A edição é ficha (`edicao: 'ficha'`) ou janela (`edicao: 'janela'`). A janela genérica é o formulário chapado: sem seção, `quando`, `dependeDe`, `calcula` nem comando. Quem precisa de algum desses edita em ficha, mesmo com poucos campos.
- **Faixa da lista:** os destinos lado a lado no miolo de uma tela com lista. Outra lista desta tela, ou outra tela. Mostrar outra tela não abre outra aba: a aba guarda o nome da tela que o menu abriu, e o painel monta a tela de destino, faixa dela incluída. O botão da lista que abre um processo dessa faixa traz o item para o painel. Tela que só existe na faixa não entra no menu.
- **Pasta com parte própria:** marca do inventário (ticket 27) na pasta inteira do legado, quando há desenho que não cabe em lista com formulário (`outro*.php`, painel, relatório ou processo). Não é um tipo de tela. Na migração, cada parte cai em tela livre, janela livre ou tela genérica.

## Na bancada (ADR 0047 a 0051)

Desde a fase 5 da bancada (15/12/2026), cada tipo de tela aparece assim no desktop logado, para todos os usuários:

| Tipo | Onde abre | Decisão |
|---|---|---|
| Lista padrão | Centro, com o inspetor da linha focada à direita (Ctrl+I) e as listas filhas no painel inferior (Ctrl+J). O clique foca; duplo clique ou Enter abrem. A seleção soma na barra de status. | ADR 0049 |
| Genérica em janela | O formulário abre no inspetor, numa coluna, no lugar da janela por cima. | ADR 0050 |
| Genérica em ficha | Aba própria no centro, até 96rem. | ADR 0050 |
| Janela livre | O documento abre em aba própria no centro, com a largura toda; as janelas que ele abre seguem modais. | ADR 0051 |
| Tela livre | Aba própria, como antes. | ADR 0019 |
| Legado (Hardness) | Aba própria, ocupando a área inteira. | ADR 0047 |

Toda tela tem um código de três letras (`codigo` em `backend/menu/entradas.php`) e abre pelo Ir para (F6), com ou sem número (ADR 0048). Para ver sem Docker: mostruário em `/?tela=bancada` (lista com inspetor e painel) e `/?tela=bancada-centros` (edição no inspetor).

## 1. Telas que já estão no backend (45)

### Tela livre: 1, e já tem arquivo

| Tela | Arquivo | Menu |
|---|---|---|
| `etc/auditoria` | `livres/etc/auditoria.tsx` ✔ | Outros > Auditoria |
| `fis/simulador` | `livres/fis/simulador.tsx` ✔ | Fiscal > Simulador fiscal |

### Janela livre: 1, e já tem arquivo

| Tela | Arquivo | Menu |
|---|---|---|
| `ven/crm` | `livres/ven/crm.tsx` ✔ | Vendas > Orçamentos e pedidos |

A lista do C.R.M. é a padrão, com a faixa Pedidos. Livre é só a janela do documento.

### Telas genéricas, editando em ficha (11)

- Cadastros: `cad/bancos`, `cad/cad007` (Certificados), `cad/clientes`, `cad/fornecedores`, `cad/funcionarios`, `cad/plano`, `cad/produtos`, `cad/representantes`, `cad/transportadoras`.
- Fiscal: `fis/cfop`, `fis/icms`.

### Telas genéricas, editando em janela (32)

- `cad/agenda`, `cad/aplicacoes`, `cad/armazens`, `cad/cad015`, `cad/certificadoprodutos`, `cad/contatos`, `cad/documentos`, `cad/enderecos`, `cad/grupos`, `cad/gruposproduto`, `cad/locacoes`, `cad/marcas`, `cad/participantes`, `cad/perifericos`, `cad/produtosconfig`, `cad/setores`, `cad/subgrupos`, `cad/unidades`.
- `fis/ajustesfiscais`, `fis/icmstransporte`, `fis/ncmgrupo`, `fis/observacoesfiscais`, `fis/paises`, `fis/regrascompra`, `fis/regrasvenda`, `fis/simples`, `fis/tiposproduto`.
- Exportações de XML: `fis/xmlnfe`, `fis/xmlnfeentrada`, `est/xmlcte`, `est/xmlcteemitido`.
- `ven/condicoes`.

### Recursos da tela genérica que o desktop desenha

Nenhuma destas telas pede arquivo em `livres/`.

| Recurso | O que o backend manda | Telas que usam | No menu hoje? |
|---|---|---|---|
| **Faixa da lista** | O item que é outra lista traz `id` e `rotulo`. O item que é outra tela traz também `rota` (`framework/src/Servico/Json.php`). O desktop monta essa rota no miolo, na mesma aba (ADR 0030). O comando com `aba` traz esse item. | `cad/produtosconfig` (7 itens), `fis/cfop` (2), `fis/tiposproduto` (2), `fis/icms` (1), `cad/locacoes` (1) | Sim |
| **Arquivo do comando** | A resposta do comando traz `arquivo: { nome, rota }`. A rota serve o arquivo uma vez só: o PDF vem `inline`, o resto como anexo. O desktop abre essa rota. | `cad/cad007` e `cad/documentos` (Abrir arquivo); as quatro exportações de XML | Os dois primeiros sim; as exportações ainda não |
| **Lupa** | O campo `tipo: "busca"` traz `busca.rota`; a lista de destino traz `chave` e `titulo` em cada linha. A lupa abre essa lista numa janela. O campo fica com o título e guarda a chave. O filtro de busca da lista faz o mesmo. | `fis/cfop`, `fis/ncmgrupo`, `fis/observacoesfiscais`, `cad/cad007`, `cad/certificadoprodutos`, `fis/xmlnfe`, `est/xmlcte` | Sim |
| **Botões CSV e PDF** | `GET csv/` e `GET pdf/` (e `lista/{aba}/csv/` e `lista/{aba}/pdf/`), com o mesmo filtro e a mesma ordem da lista. Os botões ficam na barra, com Alt+Shift+C e Alt+Shift+P. | Todas as listas | Sim |

## 2. Pastas do legado ainda sem esta tela (172)

A coluna "Pede" do inventário marca a pasta, não a tela.

- **Pasta com parte própria: 81.**
- **Pasta de tela genérica: 91.**

Notas Fiscais mostra o caso. A lista (Notas, Produtos, CC-e) continua tela genérica, com faixa. Inutilizar e Importar, que não são lista, viram tela livre nessa faixa. XML e TXT são seções de Importar. MDF-e, que já é item de menu, entra na faixa como Marcas entram na de Configuração de Produtos. O botão da grade que hoje abre Inutilizar numa janela traz o item da faixa. Incluir nota fiscal é a edição do registro, e o modo dela fica para a migração dessa tela. Pasta sem lista comum, como o PDV, é ela mesma uma tela livre. O que era aba no legado e nunca foi item de menu não ganha item de menu.

### Pastas com parte própria que estão no menu (27)

- **Vendas:** C.R.M. (crm001), Notas Fiscais, Nota de Devolução e Correção NFC-e (ven003), Análise de Orçamento (ven005), Emitir Notas Fiscais da Loja (ven012), Análise de Pedido (ven013), PDV (ven015), Emails (etc006).
- **Financeiro:** Contas a Receber, Cobranças, Créditos Troca e Serasa (fin001), Contas a Pagar (fin002), Caixa e Bancos (fin003), Análise de Crédito (fin007).
- **Estoque:** Expedição (est002), Estoque (est003), Notas Fiscais Recebidas (est004), Análise de Ordem de Compra (est016), P.C.P. (est017), Conferência Cega (etc016), S.R.M. (srm001).
- **Fiscal:** NCM (fis003), SPED Fiscal e SPED Contribuições (fis011), MDF-e (fis012).
- **Comex:** Importação (imp003), Análise PO (imp005).
- **Gerencial e Configuração:** API (api001), BI (bi002), BI Dashboards (etc011), P.C.P. (cad053).

O C.R.M. do menu novo já é a janela livre `ven/crm`. O crm001 desta lista é a pasta do legado.

### Pastas de tela genérica que estão no menu

Usuários e Perfis (cad030), Empresas (cad031), Opções (cad058), Comex (cad017), Teclas de Atalho (cad055), Conhecimentos (est005), RMA (est011), Projeção Orçamentária (fin009) e Cidades (fis005).

As exportações de XML (fis007 e est018) já estão prontas no backend. A troca do menu espera a tela genérica abrir o arquivo do comando.

### Fora da fila

- O Contábil (cont001, cont002 e cont003): as tabelas estão vazias na produção.
- O Sintegra (fis006) e o TXT NF-e (fis008): a operação não usa.

## De onde vêm os números

- **Seção 1:** o `desenho()` e o `edicao()` de cada `backend/prog/*/*/Tela.php`, e os arquivos em `frontend/src/desktop/livres/`.
- **Seção 2:** a coluna "Pede" do inventário de migração. A marca é da pasta, e é heurística: as pastas não foram abertas uma a uma.
